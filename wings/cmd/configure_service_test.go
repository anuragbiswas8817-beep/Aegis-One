package cmd

import (
	"strings"
	"testing"

	"github.com/anuragbiswas8817-beep/Aegis-One/wings/config"
)

func TestBuildAegisOneWingsUnit(t *testing.T) {
	unit := buildAegisOneWingsUnit("/usr/local/bin/aegisonewings", config.DefaultLocation)

	for _, want := range []string{
		"Description=AegisOneWings Daemon",
		"After=docker.service",
		"Requires=docker.service",
		"PartOf=docker.service",
		"User=root",
		"WorkingDirectory=/etc/aegisone",
		"ExecStart=/usr/local/bin/aegisonewings",
		"Restart=always",
		"RestartSec=5",
		"StartLimitInterval=180",
		"StartLimitBurst=30",
		"StandardOutput=journal",
		"StandardError=journal",
		"WantedBy=multi-user.target",
	} {
		if !strings.Contains(unit, want) {
			t.Fatalf("unit missing %q:\n%s", want, unit)
		}
	}
}

func TestBuildAegisOneWingsUnitCustomConfig(t *testing.T) {
	unit := buildAegisOneWingsUnit("/usr/local/bin/aegisonewings", "/opt/wings/config.yml")
	if !strings.Contains(unit, "ExecStart=/usr/local/bin/aegisonewings --config /opt/wings/config.yml") {
		t.Fatalf("expected custom config in ExecStart, got:\n%s", unit)
	}
	if !strings.Contains(unit, "WorkingDirectory=/opt/wings") {
		t.Fatalf("expected custom working directory, got:\n%s", unit)
	}
}

func TestPromptConfigureServiceInstallSkipsPackageManaged(t *testing.T) {
	prevFlags := configureFlags
	prevManaged := packageManagedAegisOneWings
	t.Cleanup(func() {
		configureFlags = prevFlags
		packageManagedAegisOneWings = prevManaged
	})

	configureFlags.InstallService = true
	configureFlags.NoService = false
	configureFlags.Quiet = true
	packageManagedAegisOneWings = func() bool { return true }

	got, err := promptConfigureServiceInstall()
	if err != nil {
		t.Fatalf("unexpected error: %v", err)
	}
	if got {
		t.Fatal("expected apt-managed install to skip service prompt/install")
	}
}

func TestInstallAegisOneWingsServiceSkipsPackageManaged(t *testing.T) {
	prevFlags := configureFlags
	prevManaged := packageManagedAegisOneWings
	t.Cleanup(func() {
		configureFlags = prevFlags
		packageManagedAegisOneWings = prevManaged
	})

	configureFlags.NoService = false
	packageManagedAegisOneWings = func() bool { return true }

	result, err := installAegisOneWingsService(config.DefaultLocation, nil)
	if err != nil {
		t.Fatalf("unexpected error: %v", err)
	}
	if !result.Skipped {
		t.Fatal("expected package-managed service install to be skipped")
	}
	if result.Installed || result.Enabled || result.Started {
		t.Fatalf("expected no service mutation, got %+v", result)
	}
	if !strings.Contains(result.Message, "apt package") {
		t.Fatalf("expected apt skip message, got %q", result.Message)
	}
}

func TestAegisOneWingsServiceSkipResult(t *testing.T) {
	prevFlags := configureFlags
	prevManaged := packageManagedAegisOneWings
	t.Cleanup(func() {
		configureFlags = prevFlags
		packageManagedAegisOneWings = prevManaged
	})

	configureFlags.NoService = true
	packageManagedAegisOneWings = func() bool { return false }
	result := aegisonewingsServiceSkipResult()
	if !result.Skipped || result.Message != "skipped by --no-service" {
		t.Fatalf("unexpected --no-service skip: %+v", result)
	}

	configureFlags.NoService = false
	packageManagedAegisOneWings = func() bool { return true }
	result = aegisonewingsServiceSkipResult()
	if !result.Skipped || !strings.Contains(result.Message, "apt package") {
		t.Fatalf("unexpected apt skip: %+v", result)
	}
}
