package websocket

import (
	"net/url"
	"strconv"
	"strings"
)

// origin is the scheme, host, and effective port of a web origin. A Panel URL
// may contain a path, but a browser Origin header cannot contain one.
type origin struct {
	scheme string
	host   string
	port   string
}

// parseOrigin parses a URL and reduces it to its origin. allowPath is used for
// configured Panel and allowlist URLs; request Origin headers must not contain
// a path (a single trailing slash is tolerated).
func parseOrigin(value string, allowPath bool) (origin, bool) {
	value = strings.TrimSpace(value)
	if value == "" || value == "null" {
		return origin{}, false
	}

	u, err := url.Parse(value)
	if err != nil || u.Scheme == "" || u.Host == "" || u.Hostname() == "" ||
		u.User != nil || u.Opaque != "" || u.RawQuery != "" || u.ForceQuery || u.Fragment != "" ||
		strings.Contains(value, "#") || strings.HasSuffix(u.Host, ":") {
		return origin{}, false
	}
	if !allowPath && u.Path != "" && u.Path != "/" {
		return origin{}, false
	}

	port := u.Port()
	if port == "" {
		switch strings.ToLower(u.Scheme) {
		case "http", "ws":
			port = "80"
		case "https", "wss":
			port = "443"
		}
	}
	if port != "" {
		number, err := strconv.Atoi(port)
		if err != nil || number < 1 || number > 65535 {
			return origin{}, false
		}
		// Treat equivalent spellings such as :080 and :80 identically.
		port = strconv.Itoa(number)
	}

	return origin{
		scheme: strings.ToLower(u.Scheme),
		host:   strings.ToLower(u.Hostname()),
		port:   port,
	}, true
}

// originAllowed reports whether a request origin is the configured Panel origin
// or an explicitly allowed origin. URL paths and default ports are normalized
// because browsers send only scheme, host, and port in the Origin header.
func originAllowed(requestOrigin, panelLocation string, allowedOrigins []string) bool {
	requestOrigin = strings.TrimSpace(requestOrigin)
	if requestOrigin == "" {
		return false
	}

	// A wildcard is an explicit operator choice. Keep its existing behavior for
	// valid origins (including null), but do not allow a missing Origin header.
	for _, allowed := range allowedOrigins {
		if strings.TrimSpace(allowed) == "*" {
			return true
		}
	}

	requested, ok := parseOrigin(requestOrigin, false)
	if !ok {
		// Preserve the existing explicit allowlist behavior for sandboxed
		// documents, but never treat a null origin as implicit trust.
		if requestOrigin == "null" {
			for _, allowed := range allowedOrigins {
				if strings.TrimSpace(allowed) == "null" {
					return true
				}
			}
		}
		return false
	}

	if panel, ok := parseOrigin(panelLocation, true); ok && requested == panel {
		return true
	}

	for _, allowed := range allowedOrigins {
		if candidate, ok := parseOrigin(allowed, true); ok && requested == candidate {
			return true
		}
	}
	return false
}
