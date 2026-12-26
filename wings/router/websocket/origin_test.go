package websocket

import "testing"

func TestOriginAllowed(t *testing.T) {
	tests := []struct {
		name           string
		requestOrigin  string
		panelLocation  string
		allowedOrigins []string
		want           bool
	}{
		{
			name:          "exact Panel origin",
			requestOrigin: "https://panel.example.com",
			panelLocation: "https://panel.example.com",
			want:          true,
		},
		{
			name:          "Panel URL trailing slash",
			requestOrigin: "https://panel.example.com",
			panelLocation: "https://panel.example.com/",
			want:          true,
		},
		{
			name:          "Panel URL subpath",
			requestOrigin: "https://panel.example.com",
			panelLocation: "https://panel.example.com/panel",
			want:          true,
		},
		{
			name:          "default HTTPS port",
			requestOrigin: "https://panel.example.com",
			panelLocation: "https://panel.example.com:443/",
			want:          true,
		},
		{
			name:          "case insensitive scheme and host",
			requestOrigin: "HTTPS://PANEL.EXAMPLE.COM",
			panelLocation: "https://panel.example.com",
			want:          true,
		},
		{
			name:           "explicit origin with trailing slash",
			requestOrigin:  "https://dashboard.example.com",
			panelLocation:  "https://panel.example.com",
			allowedOrigins: []string{"https://dashboard.example.com/"},
			want:           true,
		},
		{
			name:           "explicit wildcard",
			requestOrigin:  "https://any.example.com",
			panelLocation:  "https://panel.example.com",
			allowedOrigins: []string{"*"},
			want:           true,
		},
		{
			name:           "explicit null origin",
			requestOrigin:  " null ",
			panelLocation:  "https://panel.example.com",
			allowedOrigins: []string{"null"},
			want:           true,
		},
		{
			name:           "explicit wildcard includes null origin",
			requestOrigin:  "null",
			panelLocation:  "https://panel.example.com",
			allowedOrigins: []string{"*"},
			want:           true,
		},
		{
			name:          "different scheme",
			requestOrigin: "http://panel.example.com",
			panelLocation: "https://panel.example.com",
			want:          false,
		},
		{
			name:          "different port",
			requestOrigin: "https://panel.example.com:444",
			panelLocation: "https://panel.example.com",
			want:          false,
		},
		{
			name:          "lookalike host",
			requestOrigin: "https://panel.example.com.evil.test",
			panelLocation: "https://panel.example.com",
			want:          false,
		},
		{
			name:          "unlisted origin",
			requestOrigin: "https://attacker.example.com",
			panelLocation: "https://panel.example.com",
			want:          false,
		},
		{
			name:          "missing origin",
			requestOrigin: "",
			panelLocation: "https://panel.example.com",
			want:          false,
		},
		{
			name:           "wildcard does not trust a missing origin",
			requestOrigin:  "",
			panelLocation:  "https://panel.example.com",
			allowedOrigins: []string{"*"},
			want:           false,
		},
		{
			name:          "null origin is not implicitly trusted",
			requestOrigin: "null",
			panelLocation: "https://panel.example.com",
			want:          false,
		},
		{
			name:          "request origin cannot contain a path",
			requestOrigin: "https://panel.example.com/panel",
			panelLocation: "https://panel.example.com/panel",
			want:          false,
		},
		{
			name:          "request origin cannot contain a query",
			requestOrigin: "https://panel.example.com?",
			panelLocation: "https://panel.example.com",
			want:          false,
		},
		{
			name:          "request origin cannot contain a fragment",
			requestOrigin: "https://panel.example.com#",
			panelLocation: "https://panel.example.com",
			want:          false,
		},
		{
			name:          "malformed configured port",
			requestOrigin: "https://panel.example.com",
			panelLocation: "https://panel.example.com:",
			want:          false,
		},
	}

	for _, test := range tests {
		t.Run(test.name, func(t *testing.T) {
			if got := originAllowed(test.requestOrigin, test.panelLocation, test.allowedOrigins); got != test.want {
				t.Fatalf("originAllowed(%q, %q, %#v) = %v, want %v", test.requestOrigin, test.panelLocation, test.allowedOrigins, got, test.want)
			}
		})
	}
}
