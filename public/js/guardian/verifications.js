(function () {
    const app = window.GuardianApp;
    if (!app) return;

    const { api, showToast, escapeHtml } = app;

    const TYPE_BADGES = {
        glucose: { label: 'Blood Glucose', cls: 'bg-indigo-100 text-indigo-700' },
        insulin: { label: 'Insulin Dose', cls: 'bg-cyan-100 text-cyan-700' },
        meal: { label: 'Meal Log', cls: 'bg-emerald-100 text-emerald-700' },
    };

    let pendingItems = [];

    const renderPending = () => {
        const list = document.getElementById('pendingVerificationsList');
        const badge = document.getElementById('pendingVerificationsBadge');
        if (!list || !badge) return;

        if (!pendingItems.length) {
            badge.classList.add('hidden');
            list.innerHTML = `<p class="rounded-2xl bg-slate-50 py-4 text-center text-xs font-semibold text-slate-400">
                All child logs are verified. Nothing waiting right now.
            </p>`;
            return;
        }

        badge.textContent = String(pendingItems.length);
        badge.classList.remove('hidden');

        list.innerHTML = pendingItems.map((item) => {
            const meta = TYPE_BADGES[item.type] || TYPE_BADGES.glucose;
            const timeText = String(item.logged_time || '').slice(0, 5);
            const rowKey = `${item.type}-${item.id}`;

            return `
                <div id="verify-row-${rowKey}" class="flex flex-col justify-between gap-3 rounded-2xl border border-slate-200 bg-slate-50/70 p-4 sm:flex-row sm:items-center">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-xs font-extrabold text-indigo-700">${escapeHtml(item.child_name)}</span>
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-extrabold ${meta.cls}">${meta.label}</span>
                        </div>
                        <p class="mt-1 text-sm font-extrabold text-slate-900">${escapeHtml(item.title)}</p>
                        <p class="text-xs font-medium text-slate-500">
                            ${escapeHtml(item.subtitle)} · ${escapeHtml(item.logged_date)} ${escapeHtml(timeText)}
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button"
                            onclick="GuardianApp.verifyLog('${item.type}', ${item.id}, 'approve', this)"
                            class="rounded-xl bg-emerald-600 px-3.5 py-2 text-xs font-extrabold text-white shadow-sm transition hover:bg-emerald-700 disabled:opacity-60">
                            Confirm (+${item.xp_value} XP)
                        </button>
                        <button type="button"
                            onclick="GuardianApp.verifyLog('${item.type}', ${item.id}, 'reject', this)"
                            class="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2 text-xs font-extrabold text-rose-600 transition hover:bg-rose-100 disabled:opacity-60">
                            Reject
                        </button>
                    </div>
                </div>`;
        }).join('');
    };

    const loadPendingVerifications = async () => {
        try {
            const data = await api('/api/guardian/verifications/pending');
            pendingItems = data.items || [];
            renderPending();
        } catch (err) {
            const list = document.getElementById('pendingVerificationsList');
            if (list) {
                list.innerHTML = `<p class="text-xs font-semibold text-rose-500">${escapeHtml(err.message)}</p>`;
            }
        }
    };

    const verifyLog = async (type, id, action, btnEl) => {
        const row = document.getElementById(`verify-row-${type}-${id}`);
        const buttons = row ? row.querySelectorAll('button') : [btnEl];
        buttons.forEach((b) => { if (b) b.disabled = true; });

        try {
            const res = await api(`/api/guardian/verifications/${type}/${id}`, {
                method: 'POST',
                body: JSON.stringify({ action }),
            });

            pendingItems = pendingItems.filter((item) => !(item.type === type && item.id === id));
            renderPending();
            showToast(res.message || 'Updated.');

            if (typeof app.hooks.afterVerification === 'function') {
                await app.hooks.afterVerification();
            }
        } catch (err) {
            showToast(err.message, true);
            buttons.forEach((b) => { if (b) b.disabled = false; });
        }
    };

    document.getElementById('refreshVerificationsBtn')?.addEventListener('click', loadPendingVerifications);

    app.loadPendingVerifications = loadPendingVerifications;
    app.verifyLog = verifyLog;
})();