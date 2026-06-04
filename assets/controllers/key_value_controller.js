import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static values = {
        getEndpoint: String,
        setEndpoint: String,
    };

    static targets = [
        'keyInput', 'valueInput',
        'setStatus',
        'result',
        'resultKey', 'resultValue', 'resultSentinel', 'resultNode', 'resultRole',
        'replicaList',
    ];

    async get() {
        const key = this.keyInputTarget.value.trim();
        if (!key) return;

        try {
            const resp = await fetch(`${this.getEndpointValue}?key=${encodeURIComponent(key)}`, {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
            });
            if (!resp.ok) throw new Error(`HTTP ${resp.status}`);

            const { data } = await resp.json();

            this.resultTarget.classList.remove('data-result--hidden');
            this.resultKeyTarget.textContent = data.key;
            this.resultValueTarget.textContent = data.exists ? data.value : '(clé introuvable)';
            this.resultValueTarget.classList.toggle('data-result__value--missing', !data.exists);
            this.resultSentinelTarget.textContent = data.sourceSentinel;
            this.resultNodeTarget.textContent = data.sourceNode;
            this.resultRoleTarget.textContent = data.sourceRole.toUpperCase();

            this.replicaListTarget.innerHTML = '';
            data.replicas.forEach((r) => {
                const li = document.createElement('li');
                li.className = `replica-row ${r.synced ? 'replica-row--synced' : 'replica-row--desynced'}`;
                li.innerHTML =
                    `<span class="replica-row__node">${r.node}</span>`
                    + `<span class="replica-row__value">${r.value ?? '(null)'}</span>`
                    + `<span class="replica-row__badge">${r.synced ? 'synced' : 'desynced'}</span>`;
                this.replicaListTarget.appendChild(li);
            });
        } catch (err) {
            console.error('GET key failed:', err);
        }
    }

    async set() {
        const key = this.keyInputTarget.value.trim();
        const value = this.valueInputTarget.value.trim();
        if (!key || !value) return;

        try {
            const resp = await fetch(this.setEndpointValue, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify({ key, value }),
            });
            if (!resp.ok) throw new Error(`HTTP ${resp.status}`);

            this.setStatusTarget.textContent = `"${key}" = "${value}" écrit sur le primary.`;
            setTimeout(() => { this.setStatusTarget.textContent = ''; }, 3000);
        } catch (err) {
            this.setStatusTarget.textContent = `Erreur : ${err.message}`;
            console.error('SET key failed:', err);
        }
    }
}
