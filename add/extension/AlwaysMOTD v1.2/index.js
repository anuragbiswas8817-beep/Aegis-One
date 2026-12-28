const net = require('net');
const fs = require('fs');
const path = require('path');
const axios = require('axios');
const yaml = require('js-yaml');
const { execSync } = require('child_process');
const { EventEmitter } = require('events');

class AlwaysMOTD extends EventEmitter {
    constructor() {
        super();
        this.config = null;
        this.serverStatus = new Map();
        this.serverIdentifiers = new Map();
        this.serverDetails = new Map();
        this.redirectedPorts = new Map();
        this.motdServers = new Map();
        this.apiClients = new Map();
        this.statusCheckInterval = null;
        this.serverListCache = null;
        this.serverListCacheTime = 0;
    }

    loadConfig() {
        const configPath = path.join(__dirname, 'config.yml');
        if (!fs.existsSync(configPath)) {
            console.error('[ERROR] config.yml not found');
            process.exit(1);
        }

        try {
            this.config = yaml.load(fs.readFileSync(configPath, 'utf8'));
            this.validateConfig();
            this.setDefaults();
            this.log('info', 'Configuration loaded successfully');
            this.log('info', `Running in ${this.config.deployment.mode} mode`);
        } catch (err) {
            console.error(`[ERROR] ${err.message}`);
            process.exit(1);
        }
    }

    validateConfig() {
        const required = ['pterodactyl.url', 'pterodactyl.apiKey', 'pterodactyl.clientApiKey', 'portRange.start', 'portRange.end', 'motd.port'];
        for (const field of required) {
            if (!this.getNestedValue(this.config, field)) {
                throw new Error(`Missing required configuration: ${field}`);
            }
        }

        const requiredStates = ['offline', 'suspended', 'installing', 'starting'];
        for (const state of requiredStates) {
            if (!this.config.motd?.states?.[state]) {
                throw new Error(`Missing MOTD state: ${state}`);
            }
        }
    }

    setDefaults() {
        this.config.deployment = this.config.deployment || { mode: 'auto' };
        if (this.config.deployment.mode === 'auto') {
            this.config.deployment.mode = fs.existsSync('/etc/pterodactyl') ? 'wings' : 'proxy';
        }
        this.config.pterodactylApi = this.config.pterodactylApi || {};
        this.config.pterodactylApi.cacheTimeout = this.config.pterodactylApi.cacheTimeout || 30000;
        this.config.pterodactylApi.requestTimeout = this.config.pterodactylApi.requestTimeout || 5000;
        this.config.pterodactylApi.maxConcurrentRequests = this.config.pterodactylApi.maxConcurrentRequests || 10;
        this.config.monitoring = this.config.monitoring || { checkInterval: 10000 };
        this.config.logging = this.config.logging || { level: 'info' };
    }

    getNestedValue(obj, path) {
        return path.split('.').reduce((curr, key) => curr?.[key], obj);
    }

    log(level, message) {
        const levels = { error: 0, warn: 1, info: 2, debug: 3 };
        if (levels[level] <= (levels[this.config?.logging?.level] || 2)) {
            console.log(`[${new Date().toISOString()}] [${level.toUpperCase()}] ${message}`);
        }
    }

    initializeApiClients() {
        const httpAgent = new (require('http').Agent)({ keepAlive: true, maxSockets: 50 });
        const httpsAgent = new (require('https').Agent)({ keepAlive: true, maxSockets: 50 });

        this.apiClients.set('app', axios.create({
            baseURL: this.config.pterodactyl.url,
            headers: { 'Authorization': `Bearer ${this.config.pterodactyl.apiKey}`, 'Accept': 'application/json' },
            timeout: this.config.pterodactylApi.requestTimeout,
            httpAgent,
            httpsAgent
        }));

        this.apiClients.set('client', axios.create({
            baseURL: this.config.pterodactyl.url,
            headers: { 'Authorization': `Bearer ${this.config.pterodactyl.clientApiKey}`, 'Accept': 'application/json' },
            timeout: this.config.pterodactylApi.requestTimeout,
            httpAgent,
            httpsAgent
        }));

        this.log('info', 'API clients initialized');
    }

    async fetchServerList() {
        const now = Date.now();
        if (this.serverListCache && (now - this.serverListCacheTime) < this.config.pterodactylApi.cacheTimeout) {
            this.log('debug', 'Using cached server list');
            return true;
        }

        try {
            this.log('debug', 'Fetching server list');
            const response = await this.apiClients.get('app').get(this.config.pterodactyl.serverStatusEndpoint, {
                params: { per_page: 100, include: 'allocations' }
            });

            const servers = response.data.data || [];
            this.serverIdentifiers.clear();
            this.serverDetails.clear();

            let suspendedCount = 0, installingCount = 0, excludedCount = 0;
            const excludedEggs = this.config.excludeEggs || [];

            for (const server of servers) {
                // Skip servers with excluded eggs
                if (excludedEggs.includes(server.attributes.egg)) {
                    excludedCount++;
                    continue;
                }

                const allocations = server.attributes?.relationships?.allocations?.data || [];
                for (const allocation of allocations) {
                    const port = allocation.attributes.port;
                    if (port >= this.config.portRange.start && port <= this.config.portRange.end) {
                        const isInstalling = server.attributes.status === 'installing' ||
                            (server.attributes.container?.installed === false);
                        const isSuspended = server.attributes.suspended === true;

                        this.serverIdentifiers.set(port, server.attributes.identifier);
                        this.serverDetails.set(port, { suspended: isSuspended, installing: isInstalling });

                        if (isInstalling) installingCount++;
                        if (isSuspended) suspendedCount++;
                    }
                }
            }

            this.serverListCache = true;
            this.serverListCacheTime = now;
            const excludeMsg = excludedCount > 0 ? `, ${excludedCount} excluded` : '';
            this.log('info', `Found ${this.serverIdentifiers.size} servers (${suspendedCount} suspended, ${installingCount} installing${excludeMsg})`);
            return true;
        } catch (error) {
            this.log('error', `Error fetching server list: ${error.message}`);
            return false;
        }
    }

    async detectServerState(port) {
        const identifier = this.serverIdentifiers.get(port);
        if (!identifier) return 'offline';

        const details = this.serverDetails.get(port);
        if (details?.suspended) return 'suspended';
        if (details?.installing) return 'installing';

        try {
            const endpoint = this.config.pterodactyl.clientEndpoint.replace('%s', identifier);
            const resp = await this.apiClients.get('client').get(endpoint);
            const state = resp.data.attributes.current_state;
            if (state === 'running') return 'running';
            if (state === 'starting') return 'starting';
            return 'offline';
        } catch {
            return 'offline';
        }
    }

    // Minecraft protocol helpers
    writeVarInt(value) {
        const buffer = [];
        do {
            let byte = value & 0x7F;
            value >>>= 7;
            if (value !== 0) byte |= 0x80;
            buffer.push(byte);
        } while (value !== 0);
        return Buffer.from(buffer);
    }

    writeString(str) {
        const buf = Buffer.from(str, 'utf8');
        return Buffer.concat([this.writeVarInt(buf.length), buf]);
    }

    readVarInt(buffer, offset) {
        let numRead = 0, result = 0, read;
        do {
            if (offset + numRead >= buffer.length) return null;
            read = buffer[offset + numRead];
            result |= (read & 0x7F) << (7 * numRead);
            numRead++;
            if (numRead > 5) return null;
        } while ((read & 0x80) !== 0);
        return { value: result, length: numRead };
    }

    createStatusResponse(state) {
        const cfg = this.config.motd.states[state];
        const response = {
            version: { name: cfg.version, protocol: cfg.protocol },
            players: { max: cfg.maxPlayers, online: cfg.onlinePlayers, sample: [] },
            description: (cfg.description || '').trim()
        };

        try {
            const iconPath = this.config.motd['server-icon'];
            if (iconPath && fs.existsSync(iconPath)) {
                response.favicon = 'data:image/png;base64,' + fs.readFileSync(iconPath).toString('base64');
            }
        } catch {}

        const json = JSON.stringify(response);
        const content = Buffer.concat([Buffer.from([0x00]), this.writeString(json)]);
        return Buffer.concat([this.writeVarInt(content.length), content]);
    }

    createDisconnectPacket(message) {
        const json = JSON.stringify({ text: message });
        const content = Buffer.concat([Buffer.from([0x00]), this.writeString(json)]);
        return Buffer.concat([this.writeVarInt(content.length), content]);
    }

    createMotdServer(state) {
        const stateConfig = this.config.motd.states[state];
        if (!stateConfig) throw new Error(`No MOTD config for state: ${state}`);

        const port = this.config.motd.port + this.getStatePortOffset(state);
        const self = this;

        const server = net.createServer((socket) => {
            let connState = 'handshake';
            let buffer = Buffer.alloc(0);

            socket.on('data', (data) => {
                try {
                    buffer = Buffer.concat([buffer, data]);

                    while (buffer.length > 0) {
                        const pktLen = self.readVarInt(buffer, 0);
                        if (!pktLen) break;

                        const totalLen = pktLen.length + pktLen.value;
                        if (buffer.length < totalLen) break;

                        const packet = buffer.slice(0, totalLen);
                        buffer = buffer.slice(totalLen);

                        let offset = pktLen.length;
                        const pktId = self.readVarInt(packet, offset);
                        if (!pktId) continue;
                        offset += pktId.length;

                        if (connState === 'handshake' && pktId.value === 0x00) {
                            const proto = self.readVarInt(packet, offset);
                            if (!proto) continue;
                            offset += proto.length;

                            const addrLen = self.readVarInt(packet, offset);
                            if (!addrLen) continue;
                            offset += addrLen.length + addrLen.value + 2;

                            const nextState = self.readVarInt(packet, offset);
                            if (!nextState) continue;

                            connState = nextState.value === 1 ? 'status' : nextState.value === 2 ? 'login' : connState;
                        } else if (connState === 'status' && pktId.value === 0x00) {
                            socket.write(self.createStatusResponse(state));
                        } else if (connState === 'status' && pktId.value === 0x01) {
                            const payload = packet.slice(pktLen.length + pktId.length);
                            const pong = Buffer.concat([Buffer.from([0x01]), payload]);
                            socket.write(Buffer.concat([self.writeVarInt(pong.length), pong]));
                            socket.end();
                        } else if (connState === 'login') {
                            const kickMsg = (stateConfig.kickMessage || 'Server unavailable').trim();
                            socket.write(self.createDisconnectPacket(kickMsg));
                            socket.end();
                        }
                    }
                } catch {
                    socket.destroy();
                }
            });

            socket.on('error', () => socket.destroy());
        });

        server.on('error', (err) => self.log('error', `MOTD server error (${state}): ${err.message}`));
        server.listen(port, '0.0.0.0', () => self.log('info', `MOTD server for ${state} listening on ${port}`));

        return server;
    }

    getStatePortOffset(state) {
        return { offline: 0, suspended: 1, installing: 2, starting: 3 }[state] || 0;
    }

    initializeMotdServers() {
        for (const state of Object.keys(this.config.motd.states)) {
            try {
                this.motdServers.set(state, this.createMotdServer(state));
            } catch (err) {
                this.log('error', `Failed to create MOTD server for ${state}: ${err.message}`);
            }
        }
        this.log('info', `Initialized ${this.motdServers.size} MOTD servers`);
    }

    async executeIptables(cmd) {
        try {
            execSync(cmd, { stdio: 'ignore' });
            return true;
        } catch {
            return false;
        }
    }

    async redirectPortToMotd(port, state) {
        const motdPort = this.config.motd.port + this.getStatePortOffset(state);
        if (this.redirectedPorts.get(port) === motdPort) return;

        if (await this.executeIptables(`iptables -t nat -A PREROUTING -p tcp --dport ${port} -j REDIRECT --to-port ${motdPort}`)) {
            this.redirectedPorts.set(port, motdPort);
            this.log('debug', `Redirected port ${port} → ${motdPort} (${state})`);
        }
    }

    async removeRedirect(port) {
        const currentRedirect = this.redirectedPorts.get(port);
        if (!currentRedirect) return;

        if (await this.executeIptables(`iptables -t nat -D PREROUTING -p tcp --dport ${port} -j REDIRECT --to-port ${currentRedirect}`)) {
            this.redirectedPorts.delete(port);
            this.log('debug', `Removed redirect on port ${port}`);
        }
    }

    async updateServerStatus() {
        if (!await this.fetchServerList()) {
            this.log('warn', 'Failed to fetch server list');
            return;
        }

        const now = Date.now();
        const semaphore = new (require('semaphore'))(this.config.pterodactylApi.maxConcurrentRequests);
        const promises = [];

        for (const port of this.serverIdentifiers.keys()) {
            promises.push(new Promise(resolve => {
                semaphore.take(async () => {
                    try {
                        await this.processPortStatus(port, now);
                    } catch (err) {
                        this.log('error', `Error processing port ${port}: ${err.message}`);
                    } finally {
                        semaphore.leave();
                        resolve();
                    }
                });
            }));
        }

        await Promise.all(promises);
    }

    async processPortStatus(port, now) {
        const prev = this.serverStatus.get(port);
        const isStale = prev && (now - prev.lastChecked) > (this.config.monitoring.checkInterval * 2);

        if (prev?.state === 'running' && !isStale) return;

        const state = await this.detectServerState(port);
        const prevState = prev?.state;

        this.serverStatus.set(port, {
            state,
            lastChecked: now,
            lastChanged: state === prevState ? (prev?.lastChanged || now) : now
        });

        if (prevState === undefined) {
            this.log('debug', `Port ${port}: ${state}`);
            if (state !== 'running') await this.redirectPortToMotd(port, state);
        } else if (state !== prevState) {
            this.log('info', `Port ${port}: ${prevState} → ${state}`);
            await this.removeRedirect(port);
            if (state !== 'running') await this.redirectPortToMotd(port, state);
        }
    }

    async cleanupIptables() {
        this.log('info', 'Cleaning up iptables');
        for (const [port, motdPort] of this.redirectedPorts) {
            await this.executeIptables(
                `iptables -t nat -D PREROUTING -p tcp --dport ${port} -j REDIRECT --to-port ${motdPort}`
            );
        }
        this.redirectedPorts.clear();
    }

    async start() {
        this.log('info', 'Starting AlwaysMOTD');
        this.loadConfig();
        this.initializeApiClients();
        this.initializeMotdServers();
        await this.cleanupIptables();
        await this.updateServerStatus();

        this.statusCheckInterval = setInterval(() => this.updateServerStatus(), this.config.monitoring.checkInterval);

        this.log('info', 'AlwaysMOTD started successfully');
        this.emit('started');
    }

    async stop() {
        this.log('info', 'Stopping AlwaysMOTD');
        if (this.statusCheckInterval) clearInterval(this.statusCheckInterval);
        for (const server of this.motdServers.values()) server.close();
        await this.cleanupIptables();
        this.log('info', 'AlwaysMOTD stopped');
        this.emit('stopped');
    }
}

const app = new AlwaysMOTD();

process.on('SIGINT', async () => {
    await app.stop();
    process.exit(0);
});

process.on('SIGTERM', async () => {
    await app.stop();
    process.exit(0);
});

app.start().catch(err => {
    console.error('Failed to start:', err);
    process.exit(1);
});
