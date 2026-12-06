(() => {
    'use strict';

    const issuerDataElement = document.getElementById('issuer-data');
    if (!issuerDataElement) return;

    let ranges = {};
    try {
        ranges = JSON.parse(issuerDataElement.textContent || '{}');
    } catch (_) {
        ranges = {};
    }

    const soapNamespace = 'http://uts.edu.co/facturacion';
    const soapEnvelopeNamespace = 'http://schemas.xmlsoap.org/soap/envelope/';
    const issuerSelect = document.getElementById('issuer-select');
    const invoiceNumber = document.getElementById('invoice-number');
    const dateInput = document.getElementById('invoice-date');
    const subtotalInput = document.getElementById('subtotal');
    const form = document.getElementById('invoice-form');
    const message = document.getElementById('form-message');
    const submitButton = document.getElementById('submit-invoice');
    const currency = new Intl.NumberFormat('es-CO', {
        style: 'currency',
        currency: 'COP',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });

    function money(value) {
        const number = Number.isFinite(Number(value)) ? Number(value) : 0;
        return currency.format(number);
    }

    function xmlEscape(value) {
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&apos;');
    }

    function selectedIssuer() {
        const nit = issuerSelect ? issuerSelect.value : '';
        const option = issuerSelect ? issuerSelect.options[issuerSelect.selectedIndex] : null;
        const name = option ? option.textContent.split(' · ')[0] : '';
        return { nit, name, range: ranges[nit] || null };
    }

    function generateInvoiceNumber() {
        if (!invoiceNumber) return;
        const issuer = selectedIssuer();
        if (!issuer.range) {
            invoiceNumber.value = 'SIN-RANGO';
            return;
        }
        const start = Number(issuer.range.desde);
        const end = Number(issuer.range.hasta);
        const next = Math.floor(start + Math.random() * Math.max(1, end - start));
        invoiceNumber.value = String(issuer.range.prefijo) + String(next);
        updatePreview();
    }

    function updateRange() {
        const issuer = selectedIssuer();
        const rangeText = document.getElementById('range-description');
        const prefix = document.getElementById('range-prefix');
        const resolution = document.getElementById('resolution-number');
        const expiry = document.getElementById('range-expiry');
        const issuerName = document.getElementById('preview-issuer');
        const issuerNit = document.getElementById('preview-nit');

        if (issuerName) issuerName.textContent = issuer.name;
        if (issuerNit) issuerNit.textContent = issuer.nit;
        if (!issuer.range) {
            if (rangeText) rangeText.textContent = 'Este emisor no tiene un rango disponible.';
            if (prefix) prefix.textContent = '—';
            if (resolution) resolution.textContent = 'Sin resolución registrada';
            if (expiry) expiry.textContent = 'No disponible';
            return;
        }
        if (rangeText) {
            rangeText.textContent = issuer.range.prefijo + ' ' + Number(issuer.range.desde).toLocaleString('es-CO') + ' — ' + Number(issuer.range.hasta).toLocaleString('es-CO');
        }
        if (prefix) prefix.textContent = issuer.range.prefijo;
        if (resolution) resolution.textContent = issuer.range.resolucion;
        if (expiry) {
            const parts = String(issuer.range.fecha_vigencia || '').split('-');
            expiry.textContent = parts.length === 3 ? new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2])).toLocaleDateString('es-CO', { day: 'numeric', month: 'short', year: 'numeric' }) : 'No disponible';
        }
        generateInvoiceNumber();
    }

    function updatePreview() {
        const subtotal = Math.max(0, Number(subtotalInput && subtotalInput.value) || 0);
        const tax = Math.round(subtotal * 0.19 * 100) / 100;
        const total = subtotal + tax;
        const receiverName = document.getElementById('receiver-name').value.trim() || 'Nombre del receptor';
        const receiverId = document.getElementById('receiver-id').value.trim() || '—';
        const concept = document.getElementById('concept').value.trim() || 'Concepto de la factura';

        document.getElementById('subtotal-display').textContent = money(subtotal);
        document.getElementById('iva-display').textContent = money(tax);
        document.getElementById('total-display').textContent = money(total);
        document.getElementById('preview-number').textContent = invoiceNumber.value || '—';
        document.getElementById('preview-date').textContent = dateInput.value ? new Date(dateInput.value + 'T12:00:00').toLocaleDateString('es-CO') : '—';
        document.getElementById('preview-receiver').textContent = receiverName;
        document.getElementById('preview-receiver-id').textContent = 'CC ' + receiverId;
        document.getElementById('preview-concept').textContent = concept;
        document.getElementById('preview-subtotal').textContent = money(subtotal);
        document.getElementById('preview-total').textContent = money(total);
        return { subtotal, tax, total };
    }

    function showMessage(text, type) {
        if (!message) return;
        message.hidden = false;
        message.classList.toggle('is-error', type === 'error');
        message.textContent = text;
    }

    function responseValue(documentNode, name) {
        const nodes = documentNode.getElementsByTagNameNS('*', name);
        return nodes.length ? nodes[nodes.length - 1].textContent.trim() : '';
    }

    function makeInvoiceXml(fields, totals) {
        return '<?xml version="1.0" encoding="UTF-8"?>' +
            '<Factura>' +
                '<Numero>' + xmlEscape(invoiceNumber.value) + '</Numero>' +
                '<Fecha>' + xmlEscape(fields.fecha) + '</Fecha>' +
                '<Emisor><NIT>' + xmlEscape(fields.nitEmisor) + '</NIT><RazonSocial>' + xmlEscape(fields.emisorNombre) + '</RazonSocial></Emisor>' +
                '<Receptor><Identificacion>' + xmlEscape(fields.receptorId) + '</Identificacion><Nombre>' + xmlEscape(fields.receptorNombre) + '</Nombre></Receptor>' +
                '<Concepto>' + xmlEscape(fields.concepto) + '</Concepto>' +
                '<Totales><Subtotal>' + totals.subtotal.toFixed(2) + '</Subtotal><IVA>' + totals.tax.toFixed(2) + '</IVA><Total>' + totals.total.toFixed(2) + '</Total></Totales>' +
            '</Factura>';
    }

    function makeSoapEnvelope(nit, invoiceXml) {
        return '<?xml version="1.0" encoding="UTF-8"?>' +
            '<soapenv:Envelope xmlns:soapenv="' + soapEnvelopeNamespace + '" xmlns:fac="' + soapNamespace + '">' +
                '<soapenv:Header/><soapenv:Body>' +
                    '<fac:EnviarFacturaRequest>' +
                        '<fac:nitEmisor>' + xmlEscape(nit) + '</fac:nitEmisor>' +
                        '<fac:facturaXml>' + xmlEscape(invoiceXml) + '</fac:facturaXml>' +
                    '</fac:EnviarFacturaRequest>' +
                '</soapenv:Body>' +
            '</soapenv:Envelope>';
    }

    async function sendInvoice(event) {
        event.preventDefault();
        if (!form.reportValidity()) return;
        const issuer = selectedIssuer();
        if (!issuer.range) {
            showMessage('El emisor seleccionado no tiene una resolución configurada.', 'error');
            return;
        }

        const totals = updatePreview();
        const fields = {
            nitEmisor: issuer.nit,
            emisorNombre: issuer.name,
            fecha: dateInput.value,
            receptorId: document.getElementById('receiver-id').value.trim(),
            receptorNombre: document.getElementById('receiver-name').value.trim(),
            concepto: document.getElementById('concept').value.trim()
        };
        const xml = makeInvoiceXml(fields, totals);
        submitButton.disabled = true;
        submitButton.innerHTML = '<span>Validando documento…</span><span class="button-progress" aria-hidden="true"></span>';
        if (message) message.hidden = true;

        try {
            const response = await fetch('/servicio.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'text/xml; charset=utf-8',
                    'SOAPAction': '"' + soapNamespace + '/EnviarFactura"'
                },
                body: makeSoapEnvelope(issuer.nit, xml)
            });
            const responseText = await response.text();
            const parsed = new DOMParser().parseFromString(responseText, 'text/xml');
            if (parsed.getElementsByTagName('parsererror').length) {
                throw new Error('El servicio devolvió una respuesta XML que no se pudo interpretar.');
            }
            const state = responseValue(parsed, 'estado');
            const detail = responseValue(parsed, 'mensaje');
            if (!response.ok || !state) {
                const fault = responseValue(parsed, 'faultstring');
                throw new Error(fault || detail || 'No fue posible comunicarse con el servicio SOAP.');
            }
            if (state === 'APROBADA') {
                showMessage('Factura ' + invoiceNumber.value + ' aprobada y guardada. ' + (detail || ''), 'success');
                const stamp = document.querySelector('.paper-stamp strong');
                if (stamp) stamp.textContent = 'FACTURA APROBADA';
                window.setTimeout(() => window.location.reload(), 1800);
            } else {
                showMessage('La factura fue rechazada. ' + (detail || 'Revisa los datos e inténtalo de nuevo.'), 'error');
            }
        } catch (error) {
            showMessage(error.message || 'No fue posible conectar con el servicio. Comprueba que localhost esté iniciado.', 'error');
        } finally {
            submitButton.disabled = false;
            submitButton.innerHTML = '<span>Emitir factura</span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
        }
    }

    async function checkRanges() {
        const responseBox = document.getElementById('range-response');
        const button = document.getElementById('check-service');
        if (!responseBox || !button) return;
        responseBox.hidden = false;
        responseBox.textContent = 'Consultando el servicio SOAP…';
        button.disabled = true;
        try {
            const issuer = selectedIssuer();
            const body = '<?xml version="1.0" encoding="UTF-8"?>' +
                '<soapenv:Envelope xmlns:soapenv="' + soapEnvelopeNamespace + '" xmlns:fac="' + soapNamespace + '">' +
                    '<soapenv:Header/><soapenv:Body><fac:ConsultarRangosRequest><fac:nit>' + xmlEscape(issuer.nit) + '</fac:nit></fac:ConsultarRangosRequest></soapenv:Body>' +
                '</soapenv:Envelope>';
            const response = await fetch('/servicio.php', {
                method: 'POST',
                headers: { 'Content-Type': 'text/xml; charset=utf-8', 'SOAPAction': '"' + soapNamespace + '/ConsultarRangosNumeracion"' },
                body
            });
            const parsed = new DOMParser().parseFromString(await response.text(), 'text/xml');
            const valid = responseValue(parsed, 'valido') === 'true';
            if (valid) {
                const from = Number(responseValue(parsed, 'desde')).toLocaleString('es-CO');
                const to = Number(responseValue(parsed, 'hasta')).toLocaleString('es-CO');
                responseBox.textContent = 'Servicio confirmado: ' + responseValue(parsed, 'prefijo') + ' · rango ' + from + ' a ' + to + ' · ' + responseValue(parsed, 'fechaVigencia') + '.';
            } else {
                responseBox.textContent = responseValue(parsed, 'mensaje') || 'No hay rangos autorizados para este NIT.';
            }
        } catch (_) {
            responseBox.textContent = 'No se pudo consultar el servicio local. Comprueba que el servidor esté iniciado.';
        } finally {
            button.disabled = false;
        }
    }

    function switchView(name) {
        const allowed = ['overview', 'history', 'issuers'];
        const target = allowed.includes(name) ? name : 'overview';
        document.querySelectorAll('.view').forEach((view) => view.classList.toggle('is-visible', view.id === 'view-' + target));
        document.querySelectorAll('.nav-item[data-view]').forEach((item) => item.classList.toggle('is-active', item.dataset.view === target));
        const titles = { overview: 'Resumen', history: 'Facturas', issuers: 'Emisores' };
        const breadcrumb = document.getElementById('breadcrumb-current');
        if (breadcrumb) breadcrumb.textContent = titles[target];
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    document.querySelectorAll('[data-view]').forEach((item) => {
        item.addEventListener('click', () => switchView(item.dataset.view));
    });
    if (issuerSelect) issuerSelect.addEventListener('change', updateRange);
    const refreshNumber = document.getElementById('refresh-number');
    if (refreshNumber) refreshNumber.addEventListener('click', generateInvoiceNumber);
    if (form) form.addEventListener('submit', sendInvoice);
    if (subtotalInput) subtotalInput.addEventListener('input', updatePreview);
    ['receiver-id', 'receiver-name', 'concept'].forEach((id) => {
        const input = document.getElementById(id);
        if (input) input.addEventListener('input', updatePreview);
    });
    if (dateInput) dateInput.addEventListener('change', updatePreview);
    const checkButton = document.getElementById('check-service');
    if (checkButton) checkButton.addEventListener('click', checkRanges);

    const search = document.getElementById('invoice-search');
    if (search) {
        search.addEventListener('input', () => {
            const query = search.value.trim().toLocaleLowerCase('es');
            document.querySelectorAll('#history-table tbody tr').forEach((row) => {
                row.hidden = query !== '' && !row.dataset.search.toLocaleLowerCase('es').includes(query);
            });
        });
    }

    updateRange();
    updatePreview();
})();
