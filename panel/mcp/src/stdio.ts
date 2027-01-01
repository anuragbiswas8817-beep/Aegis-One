#!/usr/bin/env node
/**
 * AegisOne MCP - stdio entry for local Claude Desktop / Cursor.
 *
 * Env:
 *   AEGISONE_URL      Panel base URL (e.g. https://panel.example.com)
 *   AEGISONE_API_KEY  User API key (Bearer)
 */

import { StdioServerTransport } from '@modelcontextprotocol/sdk/server/stdio.js';
import { setDefaultApiKey } from './auth.js';
import { AegisOneClient } from './client.js';
import { resolvePanelFeatures } from './features.js';
import { resolveAdminAccess } from './tools/admin-common.js';
import { createAegisOneMcpServer } from './server.js';

const apiKey = process.env.AEGISONE_API_KEY?.trim();
if (!apiKey) {
    console.error('AEGISONE_API_KEY is required for stdio mode.');
    process.exit(1);
}

if (!process.env.AEGISONE_URL?.trim()) {
    console.error('AEGISONE_URL is required for stdio mode.');
    process.exit(1);
}

setDefaultApiKey(apiKey);

const client = new AegisOneClient(apiKey);
const features = await resolvePanelFeatures(client);
const admin = await resolveAdminAccess(client);
const server = createAegisOneMcpServer(features, admin);
const transport = new StdioServerTransport();
await server.connect(transport);
