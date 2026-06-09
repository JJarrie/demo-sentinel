import { Controller } from '@hotwired/stimulus';
import { FailoverState } from '../topology/failover-state.js';
import { renderBanner, renderDiagram } from '../topology/diagram.js';

export default class extends Controller {
    static values = {
        endpoint: String,
        promoteEndpoint: String,
        pollInterval: { type: Number, default: 2000 },
    };

    static targets = ['diagram', 'status', 'banner'];

    connect() {
        this.failover = new FailoverState();
        this.refresh();
        this.timer = window.setInterval(() => this.refresh(), this.pollIntervalValue);
    }

    disconnect() {
        window.clearInterval(this.timer);
    }

    async refresh() {
        try {
            const response = await fetch(this.endpointValue, {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
            });
            if (!response.ok) throw new Error(`HTTP ${response.status}`);

            const topology = (await response.json())?.data;
            if (!topology) throw new Error('Malformed payload');

            this.failover.update(topology);
            renderBanner(this.bannerTarget, topology, this.failover);
            renderDiagram(this.diagramTarget, topology, this.failover, (host, port) => this.promote(host, port));
            this.setStatus(`Updated ${new Date().toLocaleTimeString()}`, false);
        } catch (error) {
            this.setStatus(`Refresh failed: ${error.message}`, true);
        }
    }

    async promote(host, port) {
        try {
            const response = await fetch(this.promoteEndpointValue, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify({ host, port }),
            });
            if (!response.ok) {
                const payload = await response.json().catch(() => ({}));
                throw new Error(payload.error ?? `HTTP ${response.status}`);
            }
            await this.refresh();
        } catch (error) {
            this.setStatus(`Promotion failed: ${error.message}`, true);
        }
    }

    setStatus(text, isError) {
        this.statusTarget.textContent = text;
        this.statusTarget.classList.toggle('dashboard__status--error', Boolean(isError));
    }
}
