function updateMeeting(form, time) {
    const button = form.querySelector('button');
    const state = time < Number(form.dataset.opens) ? 'early'
        : time > Number(form.dataset.closes) ? 'expired'
            : 'open';

    button.disabled = state !== 'open' || form.dataset.busy === 'true';


    if (form.dataset.state === state) return;

    form.dataset.state = state;
    form.querySelectorAll('[data-hint]').forEach((hint) => {
        hint.hidden = hint.dataset.hint !== state;
    });

    const status = form.closest('article').querySelector('[data-meeting-status] .record-status');

    if (form.dataset.action === 'in') {
        const badge = status.querySelector('.status');
        badge.classList.toggle('status-upcoming', state !== 'expired');
        badge.classList.toggle('status-absent', state === 'expired');
        badge.textContent = state === 'expired' ? 'Alpa' : 'Belum absen';
        return;
    }

    if (form.dataset.action !== 'out') return;

    const missing = status.querySelector('[data-missing-exit]');

    if (state === 'expired' && !missing) {
        const label = document.createElement('small');
        label.dataset.missingExit = '';
        label.textContent = 'Belum absen pulang';
        status.append(label);
    } else if (state !== 'expired') {
        missing?.remove();
    }
}

function updatePunchFlow(forms, time) {
    const visible = forms.find((form) => form.dataset.busy === 'true')
        ?? forms.find((form) => time <= Number(form.dataset.closes))
        ?? forms.at(-1);

    forms.forEach((form) => {
        const hidden = form !== visible;
        if (form.hidden !== hidden) form.hidden = hidden;
    });
    updateMeeting(visible, time);
}

function locate() {
    return new Promise((resolve, reject) => {
        if (!window.isSecureContext || !navigator.geolocation) {
            reject(new Error('Akses lokasi memerlukan HTTPS atau localhost dan browser yang mendukung lokasi.'));
            return;
        }

        navigator.geolocation.getCurrentPosition(resolve, (error) => {
            const message = {
                1: 'Izin lokasi ditolak. Izinkan lokasi untuk situs ini di pengaturan browser, lalu coba lagi.',
                2: 'Lokasi belum ditemukan. Aktifkan layanan lokasi di perangkat, lalu coba lagi.',
                3: 'Pengambilan lokasi terlalu lama. Pindah ke tempat dengan sinyal lebih baik, lalu coba lagi.',
            };
            reject(new Error(message[error.code] ?? 'Lokasi gagal diambil. Silakan coba lagi.'));
        }, { enableHighAccuracy: true, timeout: 12_000, maximumAge: 0 });
    });
}

async function submitPunch(event, renderClock) {
    event.preventDefault();
    const form = event.currentTarget;
    const button = form.querySelector('button');
    if (button.disabled) return;

    const label = button.querySelector('[data-punch-label]');
    const feedback = form.closest('.punch-actions').querySelector('[role="alert"]');
    feedback.hidden = true;
    form.dataset.busy = 'true';
    button.disabled = true;
    label.textContent = 'Mengambil lokasi…';

    try {
        const { coords } = await locate();
        label.textContent = 'Menyimpan…';
        const response = await fetch(form.action, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
            body: JSON.stringify({
                latitude: coords.latitude, longitude: coords.longitude, accuracy: coords.accuracy,
            }),
        });

        if ([401, 419].includes(response.status) || response.redirected || response.ok) {
            window.location.reload();
            return;
        }

        const result = await response.json().catch(() => null);
        throw new Error(result?.errors?.attendance?.[0] ?? 'Absensi gagal disimpan. Silakan coba lagi.');
    } catch (error) {
        feedback.textContent = error instanceof TypeError
            ? 'Koneksi terputus. Periksa jaringan dan coba lagi.'
            : error.message;
        feedback.hidden = false;
        form.dataset.busy = 'false';
        label.textContent = form.dataset.label;
        renderClock();
    }
}

function initClock(clock) {
    const flows = Array.from(document.querySelectorAll('[data-punch-flow]'), (flow) =>
        Array.from(flow.querySelectorAll('[data-punch]'))).filter((forms) => forms.length > 0);
    const timeZone = clock.dataset.timeZone;
    const clockFormat = new Intl.DateTimeFormat('en-GB', {
        timeZone, hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23',
    });
    const dateFormat = new Intl.DateTimeFormat('id-ID', { timeZone, dateStyle: 'short' });
    let serverTime = Number(clock.dataset.serverTime);
    let lastSync = performance.now();
    const initialDate = dateFormat.format(serverTime);

    function render() {
        const now = serverTime + performance.now() - lastSync;

        if (dateFormat.format(now) !== initialDate) {
            window.location.reload();
            return;
        }

        const formatted = clockFormat.format(now);
        if (clock.textContent !== formatted) clock.textContent = formatted;
        flows.forEach((forms) => updatePunchFlow(forms, Math.floor(now / 1000)));
    }

    async function sync() {
        const requested = performance.now();
        try {
            const response = await fetch(clock.dataset.syncUrl, { cache: 'no-store', headers: { Accept: 'application/json' } });
            if (!response.ok) return;
            const result = await response.json();
            const received = performance.now();

            if (Number.isFinite(result.serverTime) && received - requested < 5000) {
                serverTime = result.serverTime;
                lastSync = (requested + received) / 2;
                render();
            }
        } catch {
            // Continue ticking from the last server time while offline.
        }
    }

    render();
    sync();
    setInterval(render, 200);
    setInterval(sync, 60_000);
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') sync();
    });

    flows.flat().forEach((form) => {
        form.addEventListener('submit', (event) => submitPunch(event, render));
    });
}

const clock = document.querySelector('[data-clock]');
if (clock) initClock(clock);

document.querySelectorAll('[data-toggle-password]').forEach((button) => {
    const input = document.getElementById(button.getAttribute('aria-controls'));
    button.hidden = false;
    button.addEventListener('click', () => {
        const visible = input.type === 'password';
        input.type = visible ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(visible));
    });
});

document.querySelector('[aria-invalid="true"]')?.focus();

document.querySelectorAll('[data-request-form]').forEach((form) => {
    const block = form.querySelector('[data-correction]');
    const toggle = () => {
        block.hidden = form.elements.kind.value !== 'correction';
        block.querySelectorAll('input').forEach((input) => { input.disabled = block.hidden; });
    };
    form.elements.kind.addEventListener('change', toggle);
    toggle();
});

const memberFilter = document.querySelector('[data-member-filter]');
if (memberFilter) {
    const members = Array.from(memberFilter.closest('fieldset').querySelectorAll('[data-member-role]'));
    const feedback = memberFilter.querySelector('[data-member-filter-feedback]');

    function filterMembers() {
        const role = memberFilter.querySelector('input:checked').value;
        members.forEach((member) => {
            member.hidden = role !== 'all' && member.dataset.memberRole !== role;
        });
        feedback.textContent = members.some((member) => !member.hidden) ? '' : 'Tidak ada anggota dengan peran ini.';
    }

    memberFilter.addEventListener('change', filterMembers);
    filterMembers();
    memberFilter.hidden = false;
}

document.querySelectorAll('[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.confirm)) event.preventDefault();
    });
});

const logoutDialog = document.getElementById('logout-dialog');
if (typeof logoutDialog?.showModal === 'function') {
    document.querySelectorAll('[data-logout-trigger]').forEach((link) => {
        link.setAttribute('aria-haspopup', 'dialog');
        link.addEventListener('click', (event) => {
            if (event.defaultPrevented || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            logoutDialog.showModal();
        });
    });
}
