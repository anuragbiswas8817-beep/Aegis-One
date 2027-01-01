package router

import (
	"bytes"
	"context"
	"io"
	"net/http"
	"regexp"
	"time"

	"emperror.dev/errors"
	"github.com/apex/log"
	"github.com/gin-gonic/gin"

	"github.com/anuragbiswas8817-beep/Aegis-One/wings/internal/aegisoneproxy"
)

// aegisoneProxyTopologyMax bounds the topology document the Panel can push.
const aegisoneProxyTopologyMax = 8 << 20

var aegisoneProxyServerPath = regexp.MustCompile(`^/servers/[A-Za-z0-9-]{1,64}$`)
var aegisoneProxyAttachPath = regexp.MustCompile(`^/servers/[A-Za-z0-9-]{1,64}/attach$`)

// aegisoneProxyAllowed lists the agent routes the Panel may reach through Wings.
func aegisoneProxyAllowed(method, path string) bool {
	switch method {
	case http.MethodGet:
		switch path {
		case "/system", "/topology", "/peers", "/networks", "/proxies":
			return true
		}
		return aegisoneProxyServerPath.MatchString(path)
	case http.MethodPut:
		return path == "/topology"
	case http.MethodPost:
		return aegisoneProxyAttachPath.MatchString(path)
	case http.MethodDelete:
		return aegisoneProxyServerPath.MatchString(path)
	}
	return false
}

// proxyAegisOneProxy forwards a request from the Panel to the AegisOneProxy
// agent on this node, so the Panel can read the node's mesh key and push the
// private network topology without reaching the agent directly.
// @Summary Call the AegisOneProxy agent
// @Description Forwards to the local AegisOneProxy agent's /api/v1 routes: GET system, topology, peers, networks, proxies and servers/{uuid}; PUT topology; POST servers/{uuid}/attach; DELETE servers/{uuid}.
// @Tags AegisOneProxy
// @Accept json
// @Produce json
// @Param path path string true "Agent route, for example system or topology"
// @Success 200 {object} map[string]interface{}
// @Failure 404 {object} ErrorResponse
// @Failure 502 {object} ErrorResponse
// @Failure 503 {object} ErrorResponse
// @Security NodeToken
// @Router /api/aegisoneproxy/{path} [get]
func proxyAegisOneProxy(c *gin.Context) {
	path := c.Param("path")
	if !aegisoneProxyAllowed(c.Request.Method, path) {
		abortWithError(c, http.StatusNotFound, "The requested resource was not found on this server.")
		return
	}
	client, err := aegisoneproxy.Current()
	if err != nil {
		if errors.Is(err, aegisoneproxy.ErrDisabled) {
			abortWithError(c, http.StatusServiceUnavailable, "AegisOneProxy is not enabled on this node")
			return
		}
		abortWithError(c, http.StatusServiceUnavailable, err.Error())
		return
	}

	var body io.Reader
	if c.Request.Method == http.MethodPut {
		if c.Request.ContentLength > aegisoneProxyTopologyMax {
			abortWithError(c, http.StatusRequestEntityTooLarge, "topology is too large")
			return
		}
		b, err := io.ReadAll(io.LimitReader(c.Request.Body, aegisoneProxyTopologyMax+1))
		if err != nil {
			abortWithError(c, http.StatusBadRequest, "could not read request body")
			return
		}
		if len(b) > aegisoneProxyTopologyMax {
			abortWithError(c, http.StatusRequestEntityTooLarge, "topology is too large")
			return
		}
		body = bytes.NewReader(b)
	}

	ctx, cancel := context.WithTimeout(c.Request.Context(), 30*time.Second)
	defer cancel()
	res, err := client.Do(ctx, c.Request.Method, "/api/v1"+path, nil, body)
	if err != nil {
		log.WithField("error", err).Warn("router: AegisOneProxy agent request failed")
		abortWithError(c, http.StatusBadGateway, "AegisOneProxy agent did not answer")
		return
	}
	defer res.Body.Close()
	contentType := res.Header.Get("Content-Type")
	if contentType == "" {
		contentType = "application/json"
	}
	c.Status(res.StatusCode)
	c.Header("Content-Type", contentType)
	_, _ = io.Copy(c.Writer, io.LimitReader(res.Body, 16<<20))
}

// detachPrivateNetworks asks the agent to disconnect a deleted server's
// container. It does nothing when the integration is off.
func detachPrivateNetworks(ctx context.Context, uuid string) {
	client, err := aegisoneproxy.Current()
	if err != nil {
		if !errors.Is(err, aegisoneproxy.ErrDisabled) {
			log.WithFields(log.Fields{"server_id": uuid, "error": err}).Warn("failed to reach AegisOneProxy during server deletion")
		}
		return
	}
	ctx, cancel := context.WithTimeout(ctx, 10*time.Second)
	defer cancel()
	if err := client.Detach(ctx, uuid); err != nil {
		log.WithFields(log.Fields{"server_id": uuid, "error": err}).Warn("failed to detach private networks during server deletion")
	}
}
