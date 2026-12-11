/* Contract & Payment Manager | Nemeton Web Portals */
'use strict';

// 1. Configuration and state
const apiMode = new URLSearchParams(location.search).get('mode') === 'api';
const state = { contracts: [], selectedId: null, busy: false };
const $ = (id) => document.getElementById(id);


// 2. Exact monetary calculations (two decimal places)

function toMinor(amount) {
    const value = String(amount);

    if (!/^[0-9]{1,10}(?:\.[0-9]{1,2})?$/.test(value)) {
        throw new Error('Invalid monetary amount.');
    }

    const [whole, fraction = ''] = value.split('.');

    return BigInt(whole) * 100n + BigInt(fraction.padEnd(2, '0'));
}

function toDecimal(minor) {
    return `${minor / 100n}.${String(minor % 100n).padStart(2, '0')}`;
}

function formatMoney(minor, currency) {
    const whole = new Intl.NumberFormat('en-US').format(minor / 100n);

    return `${currency} ${whole}.${String(minor % 100n).padStart(2, '0')}`;
}

function displayAmount(amount, currency) {
    return amount == null ? '—' : formatMoney(toMinor(amount), currency);
}


// 3. Demo data, corresponding to customer #1 in database/seed.sql.
// Changes are in memory only; a page reload restores the initial data.

const demoContracts = [
    {
        id: 1,
        contract_number: 'CTR-001',
        title: 'Website Development',
        total_amount: '3000.00',
        currency: 'EUR',
        status: 'active'
    },
    {
        id: 2,
        contract_number: 'CTR-002',
        title: 'Technical Support',
        total_amount: '600.00',
        currency: 'EUR',
        status: 'completed'
    }
];

const demoPayments = [
    {
        id: 1,
        contract_id: 1,
        reference: 'PAY-001',
        amount: '1000.00',
        status: 'paid',
        paid_at: '2026-11-01 10:00:00'
    },
    {
        id: 2,
        contract_id: 1,
        reference: 'PAY-002',
        amount: '800.00',
        status: 'paid',
        paid_at: '2026-11-15 12:30:00'
    },
    {
        id: 3,
        contract_id: 1,
        reference: 'PAY-003',
        amount: '1200.00',
        status: 'pending',
        paid_at: null
    },
    {
        id: 4,
        contract_id: 2,
        reference: 'PAY-004',
        amount: '600.00',
        status: 'paid',
        paid_at: '2026-11-20 09:00:00'
    }
];

const reservedReferences = new Set([
    'PAY-005',
    'PAY-006',
    'PAY-007'
]);

let nextPaymentId = 8;


function demoContract(id) {
    const contract = demoContracts.find(
        (item) => item.id === Number(id)
    );

    if (!contract) {
        throw new Error('Contract not found.');
    }

    return contract;
}


function demoSummary(id) {
    const contract = demoContract(id);

    const total = toMinor(contract.total_amount);

    const paid = demoPayments
        .filter((p) =>
            p.contract_id === contract.id &&
            p.status === 'paid'
        )
        .reduce((sum, p) => sum + toMinor(p.amount), 0n);

    if (total <= 0n || paid > total) {
        throw new Error(
            'Contract payment balance is inconsistent.'
        );
    }

    const outstanding = total - paid;

    const payable = ['active', 'completed']
        .includes(contract.status);

    const progress = (paid * 10000n + total / 2n) / total;

    return {
        ...contract,
        paid_amount: toDecimal(paid),

        outstanding_amount: payable
            ? toDecimal(outstanding)
            : null,

        payment_progress: payable
            ? toDecimal(progress)
            : null,

        is_fully_paid: payable && outstanding === 0n
    };
}


function validatePayment(reference, amount) {
    if (!/^[A-Za-z0-9_-]{1,100}$/.test(reference)) {
        throw new Error('Invalid payment reference.');
    }

    const minor = toMinor(amount);

    if (minor <= 0n) {
        throw new Error('Payment amount must be positive.');
    }

    return minor;
}


function requireActive(contract) {
    if (contract.status !== 'active') {
        throw new Error('Contract is not active.');
    }
}


const demo = {

    async contracts() {
        return demoContracts.map(
            (contract) => demoSummary(contract.id)
        );
    },

    async payments(id) {
        demoContract(id);

        return demoPayments
            .filter((p) => p.contract_id === Number(id))
            .map((p) => ({ ...p }))
            .sort((a, b) => b.id - a.id);
    },

    async register(id, reference, amount) {
        const minor = validatePayment(reference, amount);

        const contract = demoContract(id);

        requireActive(contract);

        if (minor > toMinor(demoSummary(id).outstanding_amount)) {
            throw new Error(
                'Payment exceeds outstanding balance.'
            );
        }

        const key = reference.toUpperCase();

        if (
            reservedReferences.has(key) ||
            demoPayments.some(
                (p) => p.reference.toUpperCase() === key
            )
        ) {
            throw new Error(
                'Payment reference already exists.'
            );
        }

        demoPayments.push({
            id: nextPaymentId++,
            contract_id: contract.id,
            reference,
            amount: toDecimal(minor),
            status: 'pending',
            paid_at: null
        });
    },

    async confirm(id, reference) {
        const contract = demoContract(id);

        const payment = demoPayments.find(
            (p) =>
                p.contract_id === contract.id &&
                p.reference.toUpperCase() === reference.toUpperCase()
        );

        if (!payment) {
            throw new Error('Payment not found.');
        }

        if (payment.status === 'paid') {
            return;
        }

        if (payment.status !== 'pending') {
            throw new Error(
                'Only pending payments can be confirmed.'
            );
        }

        requireActive(contract);

        const amount = toMinor(payment.amount);

        const outstanding = toMinor(
            demoSummary(id).outstanding_amount
        );

        if (amount <= 0n || amount > outstanding) {
            throw new Error(
                'Invalid payment or overpayment detected.'
            );
        }

        payment.status = 'paid';

        payment.paid_at = new Date()
            .toISOString()
            .slice(0, 19)
            .replace('T', ' ');

        if (amount === outstanding) {
            contract.status = 'completed';
        }
    }
};


// 4. PHP API adapter.
// No automatic fallback to demo on API failure.

async function request(path, body) {
    const options = {
        headers: {
            Accept: 'application/json'
        },
        cache: 'no-store'
    };

    if (body !== undefined) {
        options.method = 'POST';

        options.headers['Content-Type'] = 'application/json';

        options.body = JSON.stringify(body);
    }

    const response = await fetch(`./api/${path}`, options);

    let result;

    try {
        result = await response.json();

    } catch {
        throw new Error(
            `Invalid server response (HTTP ${response.status}).`
        );
    }

    if (!response.ok || result?.success !== true) {
        throw new Error(
            result?.message ||
            `Request failed (HTTP ${response.status}).`
        );
    }

    return result.data;
}


const api = {

    async contracts() {
        const contracts = await request('contracts.php');

        return Promise.all(
            contracts.map((c) =>
                request(
                    `contracts.php?contract_id=${encodeURIComponent(c.id)}`
                )
            )
        );
    },

    async payments(id) {
        return request(
            `payments.php?contract_id=${encodeURIComponent(id)}`
        );
    },

    async register(id, reference, amount) {
        return request('payments.php', {
            action: 'register',
            contract_id: id,
            reference,
            amount
        });
    },

    async confirm(id, reference) {
        return request('payments.php', {
            action: 'confirm',
            contract_id: id,
            reference
        });
    }
};

const source = apiMode ? api : demo;


// 5. Safe DOM rendering:
// Dynamic values are inserted as text, not HTML.

function element(tag, className = '', text) {
    const node = document.createElement(tag);

    node.className = className;

    if (text !== undefined) {
        node.textContent = String(text);
    }

    return node;
}


function statusBadge(status) {
    const allowed = [
        'active',
        'completed',
        'draft',
        'cancelled',
        'pending',
        'paid',
        'failed'
    ];

    return element(
        'span',
        `status-badge${allowed.includes(status) ? ` status-${status}` : ''}`,
        status
    );
}


function metric(label, value) {
    const node = element('div', 'contract-metric');

    node.append(
        element('span', '', label),
        element('strong', '', value)
    );

    return node;
}


function progressBar(contract) {
    const wrapper = element('div', 'progress-section');

    const heading = element('div', 'progress-heading');

    heading.append(
        element('span', '', 'Payment progress'),

        element(
            'strong',
            '',
            `${contract.payment_progress}%`
        )
    );

    const bar = element('progress', 'payment-progress');

    bar.max = 100;

    bar.value = Number(contract.payment_progress);

    bar.classList.toggle(
        'is-completed',
        contract.is_fully_paid
    );

    bar.setAttribute(
        'aria-label',
        'Payment progress'
    );

    wrapper.append(heading, bar);

    return wrapper;
}


function renderOverview() {
    const totals = new Map();

    for (const c of state.contracts) {
        const group = totals.get(c.currency) || {
            paid: 0n,
            outstanding: 0n
        };

        group.paid += toMinor(c.paid_amount);

        if (c.status === 'active') {
            group.outstanding += toMinor(
                c.outstanding_amount
            );
        }

        totals.set(c.currency, group);
    }

    const aggregate = (key) => [...totals]
        .map(([currency, values]) =>
            formatMoney(values[key], currency)
        )
        .join(' / ') || '—';

    $('active-contracts').textContent = state.contracts
        .filter((c) => c.status === 'active')
        .length;

    $('total-paid').textContent = aggregate('paid');

    $('total-outstanding').textContent =
        aggregate('outstanding');
}


function visibleContracts() {
    const filter = $('status-filter').value;

    return state.contracts.filter(
        (c) => filter === 'all' || c.status === filter
    );
}


function selectedContract() {
    return state.contracts.find(
        (c) => Number(c.id) === state.selectedId
    );
}


function renderContracts() {
    const list = $('contract-list');

    list.replaceChildren();

    const contracts = visibleContracts();

    if (!contracts.length) {
        list.append(
            element(
                'p',
                'empty-state',
                'No contracts match this filter.'
            )
        );
    }

    for (const c of contracts) {
        const id = Number(c.id);

        const card = element(
            'article',
            'contract-card'
        );

        card.classList.toggle(
            'is-selected',
            id === state.selectedId
        );

        const header = element(
            'div',
            'contract-card-header'
        );

        header.append(
            element(
                'span',
                'contract-number',
                c.contract_number
            ),
            statusBadge(c.status)
        );

        const metrics = element(
            'div',
            'contract-metrics'
        );

        metrics.append(
            metric(
                'Total',
                displayAmount(c.total_amount, c.currency)
            ),

            metric(
                'Paid',
                displayAmount(c.paid_amount, c.currency)
            ),

            metric(
                'Outstanding',
                displayAmount(c.outstanding_amount, c.currency)
            )
        );

        const button = element(
            'button',
            'button button-secondary',
            'View details'
        );

        button.type = 'button';

        button.dataset.busyControl = '';

        button.disabled = state.busy;

        button.setAttribute(
            'aria-expanded',
            String(id === state.selectedId)
        );

        button.setAttribute(
            'aria-controls',
            'contract-details'
        );

        button.addEventListener('click', () =>
            run(async () => {
                state.selectedId = id;

                renderContracts();

                await loadDetails();
            })
        );

        card.append(
            header,
            element('h3', 'contract-title', c.title),
            metrics
        );

        if (c.payment_progress != null) {
            card.append(progressBar(c));
        }

        card.append(button);

        list.append(card);
    }

    list.setAttribute('aria-busy', 'false');
}


function renderPayments(payments, contract) {
    const list = $('payment-list');

    list.replaceChildren();

    if (!payments.length) {
        const row = element('tr');

        const cell = element(
            'td',
            '',
            'No payments registered.'
        );

        cell.colSpan = 5;

        row.append(cell);

        list.append(row);

        return;
    }

    for (const p of payments) {
        const row = element('tr');

        const status = element('td');

        status.append(statusBadge(p.status));

        const action = element('td');

        if (
            p.status === 'pending' &&
            contract.status === 'active'
        ) {
            const button = element(
                'button',
                'button button-small button-primary',
                'Confirm'
            );

            button.type = 'button';

            button.dataset.busyControl = '';

            button.disabled = state.busy;

            button.addEventListener('click', () =>
                run(async () => {
                    await source.confirm(
                        Number(contract.id),
                        p.reference
                    );

                    await refreshAfterMutation(
                        'Payment confirmed.'
                    );
                })
            );

            action.append(button);

        } else {
            action.textContent = '—';
        }

        row.append(
            element('td', '', p.reference),

            element(
                'td',
                '',
                displayAmount(p.amount, contract.currency)
            ),

            status,

            element('td', '', p.paid_at || '—'),

            action
        );

        list.append(row);
    }
}


async function loadDetails() {
    $('contract-details').hidden = true;

    const c = selectedContract();

    if (!c) {
        return;
    }

    const payments = await source.payments(
        Number(c.id)
    );

    $('detail-number').textContent = c.contract_number;

    $('detail-title').textContent = c.title;

    $('detail-status').className =
        statusBadge(c.status).className;

    $('detail-status').textContent = c.status;

    $('detail-total').textContent = displayAmount(
        c.total_amount,
        c.currency
    );

    $('detail-paid').textContent = displayAmount(
        c.paid_amount,
        c.currency
    );

    $('detail-outstanding').textContent = displayAmount(
        c.outstanding_amount,
        c.currency
    );

    $('detail-progress-section').hidden =
        c.payment_progress == null;

    $('detail-progress-label').textContent =
        `${c.payment_progress ?? '0'}%`;

    $('detail-progress').value =
        Number(c.payment_progress ?? 0);

    $('detail-progress').classList.toggle(
        'is-completed',
        c.is_fully_paid
    );

    $('register-payment-button').hidden =
        c.status !== 'active';

    renderPayments(payments, c);

    $('contract-details').hidden = false;
}


// 6. Refresh, filtering, busy and error states

function applySelection() {
    const visible = visibleContracts();

    if (
        !visible.some(
            (c) => Number(c.id) === state.selectedId
        )
    ) {
        state.selectedId = visible.length
            ? Number(visible[0].id)
            : null;
    }
}


async function refresh() {
    $('contract-list').setAttribute(
        'aria-busy',
        'true'
    );

    $('contract-details').hidden = true;

    try {
        state.contracts = await source.contracts();

        applySelection();

        renderOverview();

        renderContracts();

        await loadDetails();

    } finally {
        $('contract-list').setAttribute(
            'aria-busy',
            'false'
        );
    }
}


function showMessage(message = '', type = 'success') {
    const node = $('app-message');

    node.textContent = message;

    node.className = `app-message is-${type}`;

    node.hidden = !message;
}


function showFormError(message = '') {
    $('payment-form-error').textContent = message;

    $('payment-form-error').hidden = !message;
}


function setBusy(busy) {
    state.busy = busy;

    const ids = [
        'refresh-button',
        'status-filter',
        'register-payment-button',
        'submit-payment-button',
        'close-dialog-button',
        'cancel-payment-button',
        'payment-reference',
        'payment-amount'
    ];

    ids.forEach((id) => {
        $(id).disabled = busy;
    });

    document
        .querySelectorAll('[data-busy-control]')
        .forEach((button) => {
            button.disabled = busy;
        });
}


async function run(
    operation,
    onError = (error) => showMessage(error.message, 'error')
) {
    if (state.busy) {
        return;
    }

    setBusy(true);

    showMessage();

    try {
        await operation();

    } catch (error) {
        onError(error);

    } finally {
        setBusy(false);
    }
}


async function refreshAfterMutation(message) {
    try {
        await refresh();

        showMessage(message);

    } catch {
        showMessage(
            `${message} Dashboard refresh failed. Please refresh manually.`,
            'error'
        );
    }
}


// 7. Payment form and user events

function openPaymentDialog() {
    const contract = selectedContract();

    if (
        state.busy ||
        !contract ||
        contract.status !== 'active'
    ) {
        return;
    }

    $('payment-form').reset();

    showFormError();

    $('payment-amount-hint').textContent =
        `Maximum outstanding balance: ${displayAmount(
            contract.outstanding_amount,
            contract.currency
        )}`;

    $('payment-dialog').showModal();
}


$('register-payment-button').addEventListener(
    'click',
    openPaymentDialog
);


for (const id of [
    'close-dialog-button',
    'cancel-payment-button'
]) {
    $(id).addEventListener('click', () =>
        $('payment-dialog').close()
    );
}


$('payment-dialog').addEventListener(
    'cancel',
    (event) => {
        if (state.busy) {
            event.preventDefault();
        }
    }
);


$('payment-form').addEventListener(
    'submit',
    (event) => {
        event.preventDefault();

        const contract = selectedContract();

        if (!contract || state.busy) {
            return;
        }

        const reference = $('payment-reference')
            .value.trim();

        const amount = $('payment-amount')
            .value.trim();

        showFormError();

        run(
            async () => {
                validatePayment(reference, amount);

                await source.register(
                    Number(contract.id),
                    reference,
                    amount
                );

                $('payment-dialog').close();

                await refreshAfterMutation(
                    'Payment registered.'
                );
            },

            (error) => showFormError(error.message)
        );
    }
);


$('status-filter').addEventListener(
    'change',
    () => run(async () => {
        applySelection();

        renderContracts();

        await loadDetails();
    })
);


$('refresh-button').addEventListener(
    'click',
    () => run(refresh)
);


// 8. Application entry point

$('mode-badge').textContent = apiMode
    ? 'PHP API mode'
    : 'Demo mode';


$('demo-notice').textContent = apiMode
    ? 'Local PHP API demonstration. All operations are simulated; no real payments.'
    : 'Demo mode: changes are stored in memory and reset when the page is reloaded.';


run(async () => {
    try {
        await refresh();

    } catch (error) {
        $('contract-list').replaceChildren(
            element(
                'p',
                'empty-state',
                'Unable to load contracts.'
            )
        );

        throw error;
    }
});