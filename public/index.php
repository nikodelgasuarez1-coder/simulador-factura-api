<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

$repo = new Repositorio($config['data_dir']);
$facturas = $repo->listarFacturas();
$contribuyentes = $repo->listarContribuyentes();
$rangos = [];
foreach ($contribuyentes as $contribuyente) {
    $nit = $contribuyente['nit'];
    $rangos[$nit] = $repo->obtenerRangos($nit);
}
usort($facturas, static fn(array $a, array $b): int => strcmp(
    (string) ($b['fecha_registro'] ?? ''),
    (string) ($a['fecha_registro'] ?? '')
));
$totalMonto = array_sum(array_map(static fn(array $factura): float => (float) ($factura['total'] ?? 0), $facturas));
$totalAprobadas = count(array_filter($facturas, static fn(array $factura): bool => ($factura['estado'] ?? '') === 'APROBADA'));
$formatMoney = static fn(float $amount): string => '$' . number_format($amount, 2, ',', '.');
$escape = static fn(mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$recent = array_slice($facturas, 0, 8);
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#173b4b">
    <title>Facturación electrónica · UTS</title>
    <link rel="stylesheet" href="/assets/app.css">
    <script defer src="/assets/app.js"></script>
</head>
<body>
<div class="app-shell">
    <aside class="sidebar" aria-label="Navegación principal">
        <a class="brand" href="/index.php" aria-label="FacturIA, inicio">
            <span class="brand-mark" aria-hidden="true">
                <svg viewBox="0 0 40 40" fill="none"><path d="M11 5.5h13l7 7v21H11V5.5Z" stroke="currentColor" stroke-width="1.7"/><path d="M24 5.5v7h7M16 19h10M16 24h10M16 29h6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/><path d="m26.5 27.5 2 2 4.5-5" stroke="#91C9B7" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </span>
            <span class="brand-copy"><strong>FacturIA</strong><small>SIMULADOR UTS</small></span>
        </a>

        <div class="nav-label">ESPACIO DE TRABAJO</div>
        <nav class="side-nav">
            <button class="nav-item is-active" type="button" data-view="overview">
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.5"/></svg>
                <span>Resumen</span>
            </button>
            <button class="nav-item" type="button" data-view="history">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6.5h16M4 12h16M4 17.5h10"/><circle cx="18" cy="17.5" r="2.5"/></svg>
                <span>Facturas</span><span class="nav-count"><?= count($facturas) ?></span>
            </button>
            <button class="nav-item" type="button" data-view="issuers">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20V8l8-4 8 4v12M8 20v-5h8v5M8 9.5h.01M12 9.5h.01M16 9.5h.01"/></svg>
                <span>Emisores</span>
            </button>
        </nav>

        <div class="nav-label nav-label-lower">RECURSOS</div>
        <nav class="side-nav">
            <a class="nav-item" href="/servicio.php?wsdl" target="_blank" rel="noreferrer">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3.5h7l4 4V20H7V3.5Z"/><path d="M14 3.5v4h4M10 12h5M10 15.5h5"/></svg>
                <span>Contrato SOAP</span>
                <svg class="external-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M13 5h6v6M19 5l-9 9"/><path d="M17 13v5H6V7h5"/></svg>
            </a>
        </nav>

        <div class="sidebar-spacer"></div>
        <div class="sidebar-note">
            <span class="note-rule"></span>
            <p>Práctica académica<br><strong>Web Services · Corte III</strong></p>
        </div>
        <div class="sidebar-user">
            <span class="avatar">ND</span>
            <span><strong>Nikolas Delgado</strong><small>Estudiante · UTS</small></span>
            <span class="user-more" aria-hidden="true">•••</span>
        </div>
    </aside>

    <main class="main-area">
        <header class="topbar">
            <div class="breadcrumb"><span>Facturación</span><span class="breadcrumb-sep">/</span><strong id="breadcrumb-current">Resumen</strong></div>
            <div class="topbar-actions">
                <span class="environment"><span class="live-dot"></span> Entorno local</span>
                <a class="topbar-link" href="/servicio.php?wsdl" target="_blank" rel="noreferrer" aria-label="Abrir contrato WSDL">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3.5v11M7.5 10l4.5 4.5 4.5-4.5M5 16.5v3h14v-3"/></svg>
                </a>
            </div>
        </header>

        <div class="content-wrap">
            <section class="view is-visible" id="view-overview">
                <div class="page-intro">
                    <div>
                        <p class="eyebrow"><span class="eyebrow-line"></span> WEB SERVICES · UTS</p>
                        <h1>Simulador de facturación</h1>
                        <p class="intro-copy">Emite, valida y consulta documentos electrónicos desde un solo lugar.</p>
                    </div>
                    <div class="date-stamp"><span>FECHA DE OPERACIÓN</span><strong><?= date('d M Y') ?></strong></div>
                </div>

                <div class="metric-strip" aria-label="Resumen de actividad">
                    <div class="metric">
                        <span class="metric-label">FACTURAS APROBADAS</span>
                        <strong><?= number_format($totalAprobadas) ?></strong>
                        <span class="metric-foot"><span class="metric-dot green"></span> Persistidas en JSON</span>
                    </div>
                    <div class="metric">
                        <span class="metric-label">TOTAL FACTURADO</span>
                        <strong class="metric-money"><?= $escape($formatMoney($totalMonto)) ?></strong>
                        <span class="metric-foot">COP · Acumulado local</span>
                    </div>
                    <div class="metric">
                        <span class="metric-label">EMISORES AUTORIZADOS</span>
                        <strong><?= number_format(count($contribuyentes)) ?></strong>
                        <span class="metric-foot">Contribuyentes de prueba</span>
                    </div>
                    <div class="metric metric-service">
                        <span class="metric-label">SERVICIO SOAP</span>
                        <strong class="service-state"><span class="live-dot"></span> Disponible</strong>
                        <span class="metric-foot"><a href="/servicio.php?wsdl" target="_blank" rel="noreferrer">Ver contrato WSDL <span aria-hidden="true">↗</span></a></span>
                    </div>
                </div>

                <div class="workspace-grid">
                    <section class="panel invoice-panel" aria-labelledby="invoice-title">
                        <div class="panel-heading">
                            <div>
                                <p class="section-kicker">NUEVO DOCUMENTO</p>
                                <h2 id="invoice-title">Emitir factura</h2>
                            </div>
                            <span class="step-indicator"><span>01</span> / 01</span>
                        </div>
                        <form id="invoice-form">
                            <div class="form-section-title"><span class="section-number">1</span><div><strong>Datos de emisión</strong><small>Emisor autorizado y numeración</small></div></div>
                            <div class="form-grid">
                                <label class="field field-wide">Emisor autorizado
                                    <select name="nitEmisor" id="issuer-select" required>
                                        <?php foreach ($contribuyentes as $c): ?>
                                            <option value="<?= $escape($c['nit']) ?>"><?= $escape($c['razon_social']) ?> · <?= $escape($c['nit']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </label>
                                <label class="field">Número de factura
                                    <span class="input-with-action"><input type="text" id="invoice-number" readonly required><button type="button" id="refresh-number" class="icon-button" aria-label="Generar otro número"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 8a7.5 7.5 0 0 0-13.2-1.5L4 9M5 16a7.5 7.5 0 0 0 13.2 1.5L20 15"/><path d="M4 5v4h4M20 19v-4h-4"/></svg></button></span>
                                </label>
                                <label class="field">Fecha de emisión
                                    <input type="date" name="fecha" id="invoice-date" required value="<?= date('Y-m-d') ?>">
                                </label>
                            </div>
                            <div class="range-inline" id="range-info" aria-live="polite">
                                <span class="range-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7.5h16M4 12h16M4 16.5h8"/><circle cx="17.5" cy="16.5" r="2.5"/></svg></span>
                                <span><strong>Rango autorizado</strong><small id="range-description">Consultando numeración…</small></span>
                                <span class="range-check" aria-label="Vigente">✓</span>
                            </div>

                            <div class="form-section-title form-section-spaced"><span class="section-number">2</span><div><strong>Datos del receptor</strong><small>Identificación y razón social</small></div></div>
                            <div class="form-grid">
                                <label class="field">Identificación
                                    <input type="text" name="receptorId" id="receiver-id" value="1098765432" required autocomplete="off">
                                </label>
                                <label class="field">Nombre o razón social
                                    <input type="text" name="receptorNombre" id="receiver-name" value="Juan Pérez" required autocomplete="organization">
                                </label>
                            </div>

                            <div class="form-section-title form-section-spaced"><span class="section-number">3</span><div><strong>Detalle de la factura</strong><small>Valor antes de impuestos</small></div></div>
                            <div class="form-grid amount-grid">
                                <label class="field field-wide">Concepto
                                    <input type="text" name="concepto" id="concept" value="Servicios de consultoría" required>
                                </label>
                                <label class="field">Subtotal (COP)
                                    <span class="currency-input"><span>$</span><input type="number" name="subtotal" id="subtotal" min="0" step="0.01" value="100000" required></span>
                                </label>
                            </div>

                            <div class="invoice-total">
                                <div><span>Subtotal</span><strong id="subtotal-display">$100.000,00</strong></div>
                                <div><span>IVA <small>19%</small></span><strong id="iva-display">$19.000,00</strong></div>
                                <div class="total-line"><span>Total a emitir</span><strong id="total-display">$119.000,00</strong></div>
                            </div>

                            <div class="form-footer">
                                <p class="form-assurance"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3.5 19 6v5.4c0 4.5-2.9 7.5-7 9.1-4.1-1.6-7-4.6-7-9.1V6l7-2.5Z"/><path d="m9 11.8 2 2 4-4"/></svg> Validación XML y registro local incluidos</p>
                                <button class="primary-button" type="submit" id="submit-invoice">
                                    <span>Emitir factura</span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                                </button>
                            </div>
                            <div class="form-message" id="form-message" role="status" aria-live="polite" hidden></div>
                        </form>
                    </section>

                    <aside class="side-column">
                        <section class="paper-preview" aria-label="Vista previa de factura">
                            <div class="paper-topline"><span>DOCUMENTO ELECTRÓNICO</span><span class="paper-corner">DIAN</span></div>
                            <div class="paper-brand">
                                <span class="paper-mark"><svg viewBox="0 0 40 40" fill="none" aria-hidden="true"><path d="M11 5.5h13l7 7v21H11V5.5Z" stroke="currentColor" stroke-width="1.7"/><path d="M24 5.5v7h7M16 19h10M16 24h10M16 29h6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg></span>
                                <span><strong id="preview-issuer">Comercializadora Andina S.A.S.</strong><small>NIT <span id="preview-nit">900123456</span></small></span>
                            </div>
                            <div class="paper-divider"></div>
                            <div class="paper-meta"><span>FACTURA DE VENTA</span><strong id="preview-number">SETP990000001</strong></div>
                            <div class="paper-meta paper-meta-soft"><span>FECHA</span><span id="preview-date"><?= date('d/m/Y') ?></span></div>
                            <div class="paper-recipient"><span>FACTURADO A</span><strong id="preview-receiver">Juan Pérez</strong><small id="preview-receiver-id">CC 1098765432</small></div>
                            <div class="paper-concept"><span id="preview-concept">Servicios de consultoría</span><strong id="preview-subtotal">$100.000,00</strong></div>
                            <div class="paper-divider"></div>
                            <div class="paper-total"><span>Total</span><strong id="preview-total">$119.000,00</strong></div>
                            <div class="paper-stamp"><span class="stamp-check">✓</span><span><strong>LISTA PARA VALIDAR</strong><small>Firma SHA-256 al emitir</small></span></div>
                            <div class="paper-bottom">SIMULACIÓN ACADÉMICA · SIN VALIDEZ TRIBUTARIA</div>
                        </section>
                        <section class="range-panel">
                            <div class="range-panel-head"><span class="range-panel-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5.5h16v13H4zM8 9.5h8M8 13h5"/></svg></span><span><strong>Resolución activa</strong><small>Autorización de numeración</small></span></div>
                            <div class="resolution-number" id="resolution-number">RES-18760000001</div>
                            <div class="resolution-grid"><span>Prefijo<strong id="range-prefix">SETP</strong></span><span>Vigencia hasta<strong id="range-expiry">31 dic 2027</strong></span></div>
                            <button type="button" class="text-button" id="check-service">Consultar rangos al servicio <span aria-hidden="true">→</span></button>
                            <div class="service-response" id="range-response" hidden></div>
                        </section>
                    </aside>
                </div>

                <section class="history-panel panel" id="recent-invoices">
                    <div class="history-head">
                        <div><p class="section-kicker">REGISTRO LOCAL</p><h2>Actividad reciente</h2></div>
                        <button class="text-button" type="button" data-view="history">Ver todas <span aria-hidden="true">→</span></button>
                    </div>
                    <?php if ($recent === []): ?>
                        <div class="empty-state"><span class="empty-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3.5h8l4 4V20H6V3.5Z"/><path d="M14 3.5v4h4M9 12h6M9 15.5h6"/></svg></span><strong>Aún no hay facturas</strong><span>La primera factura que emitas aparecerá aquí.</span></div>
                    <?php else: ?>
                        <div class="table-scroll"><table class="data-table">
                            <thead><tr><th>Número</th><th>Emisor</th><th>Receptor</th><th>Fecha</th><th>Total</th><th>Estado</th></tr></thead>
                            <tbody>
                            <?php foreach ($recent as $f): ?>
                                <tr>
                                    <td class="invoice-cell"><span class="table-file-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3.5h8l4 4V20H6V3.5Z"/><path d="M14 3.5v4h4M9 12h6M9 15.5h4"/></svg></span><strong><?= $escape($f['numero'] ?? '') ?></strong></td>
                                    <td><?= $escape($f['emisor_nombre'] ?? '') ?><small><?= $escape($f['emisor_nit'] ?? '') ?></small></td>
                                    <td><?= $escape($f['receptor'] ?? '') ?></td>
                                    <td><?= $escape($f['fecha'] ?? $f['fecha_registro'] ?? '') ?></td>
                                    <td class="amount-cell"><?= $escape($formatMoney((float) ($f['total'] ?? 0))) ?></td>
                                    <td><span class="status-pill"><span></span><?= $escape($f['estado'] ?? 'APROBADA') ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table></div>
                    <?php endif; ?>
                </section>
            </section>

            <section class="view" id="view-history">
                <div class="page-intro compact-intro"><div><p class="eyebrow"><span class="eyebrow-line"></span> REGISTRO LOCAL</p><h1>Facturas emitidas</h1><p class="intro-copy">Documentos validados y guardados en el repositorio JSON.</p></div><button class="primary-button" type="button" data-view="overview"><span>Nueva factura</span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></button></div>
                <section class="history-panel panel full-history">
                    <div class="history-head"><div><p class="section-kicker">HISTORIAL</p><h2><?= number_format(count($facturas)) ?> documentos</h2></div><label class="search-field"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.3"/><path d="m16 16 4 4"/></svg><input id="invoice-search" type="search" placeholder="Buscar por número o NIT" aria-label="Buscar facturas"></label></div>
                    <?php if ($facturas === []): ?><div class="empty-state"><strong>No hay documentos registrados</strong><span>Emite una factura para comenzar tu historial.</span></div><?php else: ?>
                    <div class="table-scroll"><table class="data-table" id="history-table"><thead><tr><th>Número</th><th>Emisor</th><th>Receptor</th><th>Fecha</th><th>Total</th><th>Estado</th></tr></thead><tbody>
                        <?php foreach ($facturas as $f): ?><tr data-search="<?= $escape(($f['numero'] ?? '') . ' ' . ($f['emisor_nit'] ?? '') . ' ' . ($f['emisor_nombre'] ?? '')) ?>"><td class="invoice-cell"><span class="table-file-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3.5h8l4 4V20H6V3.5Z"/><path d="M14 3.5v4h4M9 12h6M9 15.5h4"/></svg></span><strong><?= $escape($f['numero'] ?? '') ?></strong></td><td><?= $escape($f['emisor_nombre'] ?? '') ?><small><?= $escape($f['emisor_nit'] ?? '') ?></small></td><td><?= $escape($f['receptor'] ?? '') ?></td><td><?= $escape($f['fecha'] ?? $f['fecha_registro'] ?? '') ?></td><td class="amount-cell"><?= $escape($formatMoney((float) ($f['total'] ?? 0))) ?></td><td><span class="status-pill"><span></span><?= $escape($f['estado'] ?? 'APROBADA') ?></span></td></tr><?php endforeach; ?>
                    </tbody></table></div><?php endif; ?>
                </section>
            </section>

            <section class="view" id="view-issuers">
                <div class="page-intro compact-intro"><div><p class="eyebrow"><span class="eyebrow-line"></span> CONFIGURACIÓN ACADÉMICA</p><h1>Emisores autorizados</h1><p class="intro-copy">Contribuyentes y rangos locales disponibles para la simulación.</p></div></div>
                <div class="issuer-grid">
                    <?php foreach ($contribuyentes as $c): $r = $rangos[$c['nit']] ?? []; ?>
                    <article class="issuer-card"><div class="issuer-card-top"><span class="issuer-monogram"><?= $escape(substr($c['razon_social'], 0, 1)) ?></span><span class="issuer-active"><span></span> <?= $escape($c['estado']) ?></span></div><p class="section-kicker">CONTRIBUYENTE AUTORIZADO</p><h2><?= $escape($c['razon_social']) ?></h2><p class="issuer-nit">NIT <?= $escape($c['nit']) ?></p><div class="issuer-details"><div><span>Software ID</span><strong><?= $escape($c['software_id']) ?></strong></div><div><span>Resolución</span><strong><?= $escape($r['resolucion'] ?? 'Sin resolución') ?></strong></div><div><span>Prefijo</span><strong><?= $escape($r['prefijo'] ?? '—') ?></strong></div><div><span>Vigencia</span><strong><?= $escape($r['fecha_vigencia'] ?? '—') ?></strong></div></div></article>
                    <?php endforeach; ?>
                </div>
                <p class="academic-note"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3.5 20 18H4l8-14.5Z"/><path d="M12 9v4M12 16.5h.01"/></svg> Datos de prueba para el taller. No representan autorizaciones reales de la DIAN.</p>
            </section>
        </div>
        <footer class="app-footer"><span>FacturIA <span class="footer-dot">·</span> Simulador académico UTS</span><span>Servicio SOAP local <span class="footer-live"></span></span></footer>
    </main>
</div>
<script id="issuer-data" type="application/json"><?= json_encode($rangos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
</body>
</html>
