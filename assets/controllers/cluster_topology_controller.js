import { Controller } from '@hotwired/stimulus';

const SVG_NS = 'http://www.w3.org/2000/svg';

const NODE_WIDTH = 220;
const NODE_HEIGHT = 88;
const CANVAS_WIDTH = 1000;

const ROWS = {
    primary: 110,
    replica: 320,
    sentinel: 520,
};

const ARROW_KINDS = {
    replication: { color: '#3b82f6', dashed: false },
    monitoring: { color: '#f59e0b', dashed: true },
};

const FAILOVER_HIGHLIGHT_MS = 8000;

/*
 * Polls the GET /api/cluster/topology endpoint and renders the current
 * cluster state as an SVG diagram. Detects primary promotion between two
 * polls (new id != previous id) and highlights the freshly elected primary
 * for FAILOVER_HIGHLIGHT_MS while showing a banner.
 */
export default class extends Controller {
    static values = {
        endpoint: String,
        pollInterval: { type: Number, default: 2000 },
    };

    static targets = ['diagram', 'status', 'banner'];

    connect() {
        this.previousPrimaryId = null;
        this.failover = null;
        this.boundRefresh = () => this.refresh();
        this.refresh();
        this.timer = window.setInterval(this.boundRefresh, this.pollIntervalValue);
    }

    disconnect() {
        if (this.timer) {
            window.clearInterval(this.timer);
            this.timer = null;
        }
    }

    async refresh() {
        try {
            const response = await fetch(this.endpointValue, {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
            });
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }
            const payload = await response.json();
            const topology = payload?.data;
            if (!topology) {
                throw new Error('Malformed payload');
            }
            this.detectFailover(topology);
            this.render(topology);
            this.setStatus(`Updated ${new Date().toLocaleTimeString()}`, false);
        } catch (error) {
            this.setStatus(`Refresh failed: ${error.message}`, true);
        }
    }

    detectFailover(topology) {
        const currentPrimaryId = topology.primary?.id ?? null;
        const isUp = topology.primary?.status === 'up';
        if (
            this.previousPrimaryId !== null
            && currentPrimaryId !== null
            && currentPrimaryId !== this.previousPrimaryId
            && isUp
        ) {
            this.failover = {
                at: Date.now(),
                from: this.previousPrimaryId,
                to: currentPrimaryId,
            };
        }
        if (currentPrimaryId !== null) {
            this.previousPrimaryId = currentPrimaryId;
        }
    }

    isFailoverActive() {
        return this.failover !== null
            && Date.now() - this.failover.at < FAILOVER_HIGHLIGHT_MS;
    }

    setStatus(text, isError) {
        this.statusTarget.textContent = text;
        this.statusTarget.classList.toggle('dashboard__status--error', Boolean(isError));
    }

    isClusterEmpty(topology) {
        return !topology.primary && topology.replicas.length === 0 && topology.sentinels.length === 0;
    }

    renderBanner(topology) {
        if (this.isFailoverActive()) {
            this.bannerTarget.textContent =
                `Failover detected — primary promoted: ${this.failover.from} → ${this.failover.to}`;
            this.bannerTarget.classList.add('dashboard__banner--visible');
            this.bannerTarget.classList.remove('dashboard__banner--alert');
            return;
        }
        if (!this.isClusterEmpty(topology) && (!topology.primary || topology.primary.status === 'down')) {
            this.bannerTarget.textContent =
                'Primary unreachable — sentinels are racing to elect a new one…';
            this.bannerTarget.classList.add('dashboard__banner--visible', 'dashboard__banner--alert');
            return;
        }
        this.bannerTarget.classList.remove('dashboard__banner--visible', 'dashboard__banner--alert');
    }

    render(topology) {
        this.renderBanner(topology);

        const svg = this.diagramTarget;
        while (svg.firstChild) {
            svg.removeChild(svg.firstChild);
        }

        svg.appendChild(this.buildDefs());

        const primaryPos = topology.primary
            ? { x: CANVAS_WIDTH / 2, y: ROWS.primary }
            : { x: CANVAS_WIDTH / 2, y: ROWS.primary };
        const replicaPositions = this.distributeRow(topology.replicas.length, ROWS.replica);
        const sentinelPositions = this.distributeRow(topology.sentinels.length, ROWS.sentinel);

        // Draw arrows behind cards.
        if (topology.primary) {
            replicaPositions.forEach((pos) => this.drawArrow(svg, primaryPos, pos, 'replication'));
        }
        sentinelPositions.forEach((pos) => this.drawArrow(svg, pos, primaryPos, 'monitoring'));

        const failoverActive = this.isFailoverActive();
        const promotedId = failoverActive ? this.failover.to : null;

        if (topology.primary) {
            this.drawNode(svg, primaryPos, {
                title: 'PRIMARY',
                label: topology.primary.id,
                detail: this.primaryDetail(topology.primary, topology.replicas),
                status: topology.primary.status,
                kind: 'primary',
                highlighted: topology.primary.id === promotedId,
            });
        } else if (!this.isClusterEmpty(topology)) {
            this.drawMissingPrimary(svg, primaryPos);
        }

        topology.replicas.forEach((replica, idx) => this.drawNode(svg, replicaPositions[idx], {
            title: 'REPLICA',
            label: replica.id,
            detail: replica.status === 'down' ? 'link broken' : 'replicating',
            status: replica.status,
            kind: 'replica',
            highlighted: false,
        }));

        topology.sentinels.forEach((sentinel, idx) => this.drawNode(svg, sentinelPositions[idx], {
            title: 'SENTINEL',
            label: sentinel.id,
            detail: 'monitors mymaster',
            status: sentinel.status,
            kind: 'sentinel',
            highlighted: false,
        }));
    }

    primaryDetail(primary, replicas) {
        const upReplicas = replicas.filter((r) => r.status === 'up').length;
        return `${upReplicas}/${replicas.length} replicas linked`;
    }

    distributeRow(count, y) {
        if (count <= 0) {
            return [];
        }
        const step = CANVAS_WIDTH / (count + 1);
        return Array.from({ length: count }, (_, i) => ({ x: step * (i + 1), y }));
    }

    buildDefs() {
        const defs = document.createElementNS(SVG_NS, 'defs');
        for (const [kind, { color }] of Object.entries(ARROW_KINDS)) {
            const marker = document.createElementNS(SVG_NS, 'marker');
            marker.setAttribute('id', `arrow-${kind}`);
            marker.setAttribute('viewBox', '0 0 10 10');
            marker.setAttribute('refX', '9');
            marker.setAttribute('refY', '5');
            marker.setAttribute('markerWidth', '7');
            marker.setAttribute('markerHeight', '7');
            marker.setAttribute('orient', 'auto-start-reverse');
            const path = document.createElementNS(SVG_NS, 'path');
            path.setAttribute('d', 'M0 0 L10 5 L0 10 z');
            path.setAttribute('fill', color);
            marker.appendChild(path);
            defs.appendChild(marker);
        }
        return defs;
    }

    drawArrow(svg, from, to, kind) {
        const { color, dashed } = ARROW_KINDS[kind];
        const [adjustedFrom, adjustedTo] = this.shrinkSegment(from, to, NODE_HEIGHT / 2 + 8);
        const line = document.createElementNS(SVG_NS, 'line');
        line.setAttribute('x1', adjustedFrom.x);
        line.setAttribute('y1', adjustedFrom.y);
        line.setAttribute('x2', adjustedTo.x);
        line.setAttribute('y2', adjustedTo.y);
        line.setAttribute('stroke', color);
        line.setAttribute('stroke-width', '2');
        if (dashed) {
            line.setAttribute('stroke-dasharray', '6 4');
        }
        line.setAttribute('marker-end', `url(#arrow-${kind})`);
        line.setAttribute('class', `arrow arrow--${kind}`);
        svg.appendChild(line);
    }

    shrinkSegment(from, to, pad) {
        const dx = to.x - from.x;
        const dy = to.y - from.y;
        const length = Math.sqrt(dx * dx + dy * dy) || 1;
        const ux = dx / length;
        const uy = dy / length;
        return [
            { x: from.x + ux * pad, y: from.y + uy * pad },
            { x: to.x - ux * pad, y: to.y - uy * pad },
        ];
    }

    drawNode(svg, pos, { title, label, detail, status, kind, highlighted }) {
        const x = pos.x - NODE_WIDTH / 2;
        const y = pos.y - NODE_HEIGHT / 2;
        const group = document.createElementNS(SVG_NS, 'g');
        group.setAttribute('transform', `translate(${x}, ${y})`);
        const classes = [`node`, `node--${kind}`, `node--${status}`];
        if (highlighted) {
            classes.push('node--just-promoted');
        }
        group.setAttribute('class', classes.join(' '));

        const rect = document.createElementNS(SVG_NS, 'rect');
        rect.setAttribute('width', NODE_WIDTH);
        rect.setAttribute('height', NODE_HEIGHT);
        rect.setAttribute('rx', '14');
        rect.setAttribute('ry', '14');
        rect.setAttribute('class', 'node__card');
        group.appendChild(rect);

        group.appendChild(this.makeText(NODE_WIDTH / 2, 22, title, 'node__title'));
        group.appendChild(this.makeText(NODE_WIDTH / 2, 46, label, 'node__label'));
        group.appendChild(this.makeText(NODE_WIDTH / 2, 66, detail, 'node__detail'));

        const badge = this.makeText(NODE_WIDTH - 14, 82, status.toUpperCase(), 'node__status');
        badge.setAttribute('text-anchor', 'end');
        group.appendChild(badge);

        svg.appendChild(group);
    }

    drawMissingPrimary(svg, pos) {
        const x = pos.x - NODE_WIDTH / 2;
        const y = pos.y - NODE_HEIGHT / 2;
        const group = document.createElementNS(SVG_NS, 'g');
        group.setAttribute('transform', `translate(${x}, ${y})`);
        group.setAttribute('class', 'node node--primary node--down');

        const rect = document.createElementNS(SVG_NS, 'rect');
        rect.setAttribute('width', NODE_WIDTH);
        rect.setAttribute('height', NODE_HEIGHT);
        rect.setAttribute('rx', '14');
        rect.setAttribute('ry', '14');
        rect.setAttribute('class', 'node__card');
        group.appendChild(rect);

        group.appendChild(this.makeText(NODE_WIDTH / 2, 36, 'NO PRIMARY', 'node__title'));
        group.appendChild(this.makeText(NODE_WIDTH / 2, 60, 'Sentinels electing…', 'node__detail'));

        svg.appendChild(group);
    }

    makeText(x, y, content, className) {
        const text = document.createElementNS(SVG_NS, 'text');
        text.setAttribute('x', x);
        text.setAttribute('y', y);
        text.setAttribute('text-anchor', 'middle');
        text.setAttribute('class', className);
        text.textContent = content;
        return text;
    }
}
