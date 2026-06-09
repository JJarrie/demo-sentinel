import { SVG_NS, NODE_WIDTH, NODE_HEIGHT, CANVAS_WIDTH, ROWS, ARROW_KINDS } from './constants.js';

// ─── Public API ──────────────────────────────────────────────────────────────

export function renderBanner(bannerEl, topology, state) {
    if (state.isActive()) {
        bannerEl.textContent =
            `Failover detected — primary promoted: ${state.current.from} → ${state.current.to}`;
        bannerEl.classList.add('dashboard__banner--visible');
        bannerEl.classList.remove('dashboard__banner--alert');
        return;
    }
    if (!isClusterEmpty(topology) && (!topology.primary || state.resolvedStatus(topology.primary) === 'down')) {
        bannerEl.textContent = 'Primary unreachable — sentinels are racing to elect a new one…';
        bannerEl.classList.add('dashboard__banner--visible', 'dashboard__banner--alert');
        return;
    }
    bannerEl.classList.remove('dashboard__banner--visible', 'dashboard__banner--alert');
}

export function renderDiagram(svg, topology, state, onPromote) {
    clearSvg(svg);
    svg.appendChild(buildDefs());

    const primaryPos = { x: CANVAS_WIDTH / 2, y: ROWS.primary };
    const replicaPositions = distributeRow(topology.replicas.length, ROWS.replica);
    const sentinelPositions = distributeRow(topology.sentinels.length, ROWS.sentinel);

    drawArrows(svg, topology, primaryPos, replicaPositions, sentinelPositions);
    drawPrimary(svg, topology, state, primaryPos);
    drawReplicas(svg, topology, state, replicaPositions, onPromote);
    drawSentinels(svg, topology, sentinelPositions);
}

// ─── Layout helpers ───────────────────────────────────────────────────────────

function isClusterEmpty(topology) {
    return !topology.primary && topology.replicas.length === 0 && topology.sentinels.length === 0;
}

function distributeRow(count, y) {
    if (count <= 0) return [];
    const step = CANVAS_WIDTH / (count + 1);
    return Array.from({ length: count }, (_, i) => ({ x: step * (i + 1), y }));
}

function primaryDetail(primary, replicas) {
    const up = replicas.filter((r) => r.status === 'up').length;
    return `${up}/${replicas.length} replicas linked`;
}

// ─── Draw orchestration ───────────────────────────────────────────────────────

function clearSvg(svg) {
    while (svg.firstChild) svg.removeChild(svg.firstChild);
}

function drawArrows(svg, topology, primaryPos, replicaPositions, sentinelPositions) {
    if (topology.primary) {
        replicaPositions.forEach((pos) => drawArrow(svg, primaryPos, pos, 'replication'));
    }
    sentinelPositions.forEach((pos) => drawArrow(svg, pos, primaryPos, 'monitoring'));
}

function drawPrimary(svg, topology, state, primaryPos) {
    if (topology.primary && !state.justDetected) {
        const promotedId = state.isActive() ? state.current.to : null;
        drawNode(svg, primaryPos, {
            title: 'PRIMARY',
            label: topology.primary.id,
            detail: primaryDetail(topology.primary, topology.replicas),
            status: state.resolvedStatus(topology.primary),
            kind: 'primary',
            highlighted: topology.primary.id === promotedId,
        });
        return;
    }
    if (!isClusterEmpty(topology)) {
        drawMissingPrimary(svg, primaryPos);
    }
}

function drawReplicas(svg, topology, state, replicaPositions, onPromote) {
    const canPromote = topology.sentinels.length === 0;
    topology.replicas.forEach((replica, idx) => drawNode(svg, replicaPositions[idx], {
        title: 'REPLICA',
        label: replica.id,
        detail: replica.status === 'down' ? 'link broken' : 'replicating',
        status: replica.status,
        kind: 'replica',
        highlighted: false,
        onPromote: canPromote && replica.status === 'up' ? () => onPromote(replica.host, replica.port) : null,
    }));
}

function drawSentinels(svg, topology, sentinelPositions) {
    topology.sentinels.forEach((sentinel, idx) => drawNode(svg, sentinelPositions[idx], {
        title: 'SENTINEL',
        label: sentinel.id,
        detail: 'monitors mymaster',
        status: sentinel.status,
        kind: 'sentinel',
        highlighted: false,
    }));
}

// ─── SVG primitives ───────────────────────────────────────────────────────────

function buildDefs() {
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

function drawArrow(svg, from, to, kind) {
    const { color, dashed } = ARROW_KINDS[kind];
    const [adjustedFrom, adjustedTo] = clipArrow(from, to);
    const line = document.createElementNS(SVG_NS, 'line');
    line.setAttribute('x1', adjustedFrom.x);
    line.setAttribute('y1', adjustedFrom.y);
    line.setAttribute('x2', adjustedTo.x);
    line.setAttribute('y2', adjustedTo.y);
    line.setAttribute('stroke', color);
    line.setAttribute('stroke-width', '2');
    if (dashed) line.setAttribute('stroke-dasharray', '6 4');
    line.setAttribute('marker-end', `url(#arrow-${kind})`);
    line.setAttribute('class', `arrow arrow--${kind}`);
    svg.appendChild(line);
}

function clipArrow(from, to) {
    return [clipExitPoint(from, to), clipExitPoint(to, from)];
}

function clipExitPoint(cardCenter, other) {
    const dx = other.x - cardCenter.x;
    const dy = other.y - cardCenter.y;
    const candidates = [];
    if (Math.abs(dx) > 1e-6) candidates.push((NODE_WIDTH / 2) / Math.abs(dx));
    if (Math.abs(dy) > 1e-6) candidates.push((NODE_HEIGHT / 2) / Math.abs(dy));
    if (candidates.length === 0) return cardCenter;
    const t = Math.min(...candidates);
    return { x: cardCenter.x + t * dx, y: cardCenter.y + t * dy };
}

function drawNode(svg, pos, { title, label, detail, status, kind, highlighted, onPromote = null }) {
    const x = pos.x - NODE_WIDTH / 2;
    const y = pos.y - NODE_HEIGHT / 2;
    const group = document.createElementNS(SVG_NS, 'g');
    const classes = ['node', `node--${kind}`, `node--${status}`];
    if (highlighted) classes.push('node--just-promoted');
    group.setAttribute('class', classes.join(' '));
    group.setAttribute('transform', `translate(${x}, ${y})`);

    const rect = document.createElementNS(SVG_NS, 'rect');
    rect.setAttribute('width', NODE_WIDTH);
    rect.setAttribute('height', NODE_HEIGHT);
    rect.setAttribute('rx', '14');
    rect.setAttribute('ry', '14');
    rect.setAttribute('class', 'node__card');
    group.appendChild(rect);

    group.appendChild(makeText(NODE_WIDTH / 2, 22, title, 'node__title'));
    group.appendChild(makeText(NODE_WIDTH / 2, 46, label, 'node__label'));
    group.appendChild(makeText(NODE_WIDTH / 2, 66, detail, 'node__detail'));

    const badge = makeText(NODE_WIDTH - 14, 82, status.toUpperCase(), 'node__status');
    badge.setAttribute('text-anchor', 'end');
    group.appendChild(badge);

    if (onPromote) group.appendChild(makePromoteButton(onPromote));

    svg.appendChild(group);
}

function drawMissingPrimary(svg, pos) {
    const group = document.createElementNS(SVG_NS, 'g');
    group.setAttribute('transform', `translate(${pos.x - NODE_WIDTH / 2}, ${pos.y - NODE_HEIGHT / 2})`);
    group.setAttribute('class', 'node node--primary node--down');

    const rect = document.createElementNS(SVG_NS, 'rect');
    rect.setAttribute('width', NODE_WIDTH);
    rect.setAttribute('height', NODE_HEIGHT);
    rect.setAttribute('rx', '14');
    rect.setAttribute('ry', '14');
    rect.setAttribute('class', 'node__card');
    group.appendChild(rect);

    group.appendChild(makeText(NODE_WIDTH / 2, 36, 'NO PRIMARY', 'node__title'));
    group.appendChild(makeText(NODE_WIDTH / 2, 60, 'Sentinels electing…', 'node__detail'));

    svg.appendChild(group);
}

function makePromoteButton(onPromote) {
    const btn = document.createElementNS(SVG_NS, 'g');
    btn.setAttribute('class', 'node__promote-btn');

    const rect = document.createElementNS(SVG_NS, 'rect');
    rect.setAttribute('x', '10');
    rect.setAttribute('y', '68');
    rect.setAttribute('width', '76');
    rect.setAttribute('height', '16');
    rect.setAttribute('rx', '8');
    btn.appendChild(rect);

    const text = document.createElementNS(SVG_NS, 'text');
    text.setAttribute('x', '48');
    text.setAttribute('y', '79');
    text.setAttribute('text-anchor', 'middle');
    text.setAttribute('class', 'node__promote-label');
    text.textContent = 'PROMOTE';
    btn.appendChild(text);

    btn.addEventListener('click', (e) => { e.stopPropagation(); onPromote(); });

    return btn;
}

function makeText(x, y, content, className) {
    const text = document.createElementNS(SVG_NS, 'text');
    text.setAttribute('x', x);
    text.setAttribute('y', y);
    text.setAttribute('text-anchor', 'middle');
    text.setAttribute('class', className);
    text.textContent = content;
    return text;
}
