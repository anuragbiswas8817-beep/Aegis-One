//go:build aegisoneproxy_e2e

package docker

// End-to-end check of the AegisOneProxy integration against a real Docker
// daemon and a real AegisOneProxy agent. Run by scripts/aegisoneproxy-e2e.sh
// inside a node; AEGISONE_E2E_UUID names the server to create and start.

import (
	"context"
	"os"
	"path/filepath"
	"slices"
	"testing"
	"time"

	"github.com/docker/docker/api/types/container"

	"github.com/anuragbiswas8817-beep/Aegis-One/wings/config"
	"github.com/anuragbiswas8817-beep/Aegis-One/wings/environment"
	"github.com/anuragbiswas8817-beep/Aegis-One/wings/internal/aegisoneproxy"
)

func TestAegisOneProxyE2ECreate(t *testing.T) {
	uuid := os.Getenv("AEGISONE_E2E_UUID")
	wantIP := os.Getenv("AEGISONE_E2E_IP")
	wantDNS := os.Getenv("AEGISONE_E2E_GATEWAY")
	if uuid == "" {
		t.Skip("AEGISONE_E2E_UUID is not set")
	}
	cfg, err := config.NewAtPath(filepath.Join(t.TempDir(), "config.yml"))
	if err != nil {
		t.Fatal(err)
	}
	cfg.AuthenticationTokenId = "id"
	cfg.AuthenticationToken = "token"
	if err := cfg.ResolveToken(false); err != nil {
		t.Fatal(err)
	}
	// The test nodes run without IPv6.
	cfg.Docker.Network.IPv6 = false
	cfg.AegisOneProxy = config.AegisOneProxyConfiguration{Enabled: true, Url: "http://127.0.0.1:8443", ConfigFile: "/etc/aegisoneproxy/config.yml", Timeout: 10}
	config.Set(cfg)

	ctx, cancel := context.WithTimeout(context.Background(), 2*time.Minute)
	defer cancel()
	if err := environment.ConfigureDocker(ctx); err != nil {
		t.Fatal(err)
	}
	if !aegisoneproxy.Available() {
		t.Fatal("private_networks feature is not reported")
	}

	e, err := New(uuid, &Metadata{Image: "~" + os.Getenv("AEGISONE_E2E_IMAGE")}, environment.NewConfiguration(environment.Settings{
		Allocations: environment.Allocations{DefaultMapping: &environment.DefaultAllocationMapping{Ip: "0.0.0.0", Port: 0}},
	}, []string{"STARTUP=sh"}))
	if err != nil {
		t.Fatal(err)
	}
	if err := e.Create(); err != nil {
		t.Fatal(err)
	}

	st, err := e.client.ContainerInspect(ctx, uuid)
	if err != nil {
		t.Fatal(err)
	}
	if wantIP == "" {
		// Not a member of any network: nothing of AegisOneProxy is applied.
		if _, ok := st.NetworkSettings.Networks["aegisoneproxy_mc"]; ok {
			t.Fatal("non-member attached to aegisoneproxy_mc")
		}
		for _, v := range st.Config.Env {
			if len(v) > 13 && v[:13] == "AEGISONEPROXY_" {
				t.Fatalf("non-member got %s", v)
			}
		}
		if err := e.client.ContainerStart(ctx, uuid, container.StartOptions{}); err != nil {
			t.Fatal(err)
		}
		return
	}

	// Attached with its fixed address before it starts.
	ep, ok := st.NetworkSettings.Networks["aegisoneproxy_mc"]
	if !ok || ep.IPAMConfig == nil || ep.IPAMConfig.IPv4Address != wantIP {
		t.Fatalf("container not attached to aegisoneproxy_mc with %s: %+v", wantIP, st.NetworkSettings.Networks)
	}
	if !slices.Contains(st.Config.Env, "AEGISONEPROXY_IP="+wantIP) {
		t.Fatalf("AEGISONEPROXY_IP missing from %v", st.Config.Env)
	}
	if len(st.HostConfig.DNS) == 0 || st.HostConfig.DNS[0] != wantDNS {
		t.Fatalf("internal resolver %s is not first: %v", wantDNS, st.HostConfig.DNS)
	}
	if err := e.client.ContainerStart(ctx, uuid, container.StartOptions{}); err != nil {
		t.Fatal(err)
	}
}
