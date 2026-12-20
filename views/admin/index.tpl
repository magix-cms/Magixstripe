{extends file="layout.tpl"}

{block name='head:title'}Configuration Magixstripe{/block}

{block name='article'}
    {assign var="current_mode" value=$stripe_config.mode|default:'test'}

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="bi bi-credit-card me-2 text-primary"></i> Magixstripe
        </h1>
        <div class="d-flex flex-wrap gap-2">
            <span class="badge {if $current_mode == 'live'}bg-success{else}bg-warning text-dark{/if} fs-6">
                Mode : {$current_mode|upper}
            </span>
            <span class="badge {if !empty($cartpay_link.active)}bg-primary{else}bg-secondary{/if} fs-6">
                Magixcartpay : {if !empty($cartpay_link.active)}Lié{else}Désactivé{/if}
            </span>
        </div>
    </div>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white py-3">
            <h6 class="m-0 fw-bold text-primary">Configuration de l'API &amp; Mode de fonctionnement</h6>
        </div>
        <div class="card-body p-4">
            <form action="index.php?controller=Magixstripe&action=saveConfig" method="post" class="validate_form">
                <input type="hidden" name="hashtoken" value="{$hashtoken}">

                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label fw-bold" for="stripe_mode">Mode actif</label>
                        <select class="form-select" id="stripe_mode" name="mode">
                            <option value="test" {if $current_mode == 'test'}selected{/if}>Test (Sandbox)</option>
                            <option value="live" {if $current_mode == 'live'}selected{/if}>Production (Live)</option>
                        </select>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" role="switch" id="cartpay_linked" name="cartpay_linked" value="1"
                                   {if !empty($cartpay_link.active)}checked{/if}>
                            <label class="form-check-label fw-medium" for="cartpay_linked">
                                Activer la liaison avec Magixcartpay
                            </label>
                            <div class="form-text text-muted small">
                                Décochez pour tester Stripe seul sans l'afficher dans le panier clients.
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" role="switch" id="test_admin_only" name="test_admin_only" value="1"
                                   {if !isset($stripe_config.test_admin_only) || $stripe_config.test_admin_only == 1}checked{/if}>
                            <label class="form-check-label fw-medium" for="test_admin_only">
                                Mode test réservé aux admins
                            </label>
                            <div class="form-text text-muted small">
                                Masque l'option aux visiteurs si la liaison boutique est active en mode Test.
                            </div>
                        </div>
                    </div>
                </div>

                <hr class="my-4">

                {* --- CLÉS TEST --- *}
                <h6 class="fw-bold text-warning-emphasis mb-3">
                    <i class="bi bi-flask me-1"></i> Clés Stripe — Mode Test
                </h6>
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label fw-bold" for="test_public_key">Clé Publique Test (pk_test_...)</label>
                        <input type="text" class="form-control" id="test_public_key" name="test_public_key"
                               value="{$stripe_config.test_public_key|default:''|escape}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold" for="test_secret_key">Clé Secrète Test (sk_test_...)</label>
                        <input type="password" class="form-control" id="test_secret_key" name="test_secret_key"
                               value="{$stripe_config.test_secret_key|default:''|escape}" autocomplete="new-password">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-bold" for="test_webhook_secret">Clé Secrète du Webhook Test (whsec_...)</label>
                        <input type="text" class="form-control" id="test_webhook_secret" name="test_webhook_secret"
                               value="{$stripe_config.test_webhook_secret|default:''|escape}">
                    </div>
                </div>

                <hr class="my-4">

                {* --- CLÉS LIVE --- *}
                <h6 class="fw-bold text-success mb-3">
                    <i class="bi bi-shield-check me-1"></i> Clés Stripe — Production (Live)
                </h6>
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label fw-bold" for="public_key">Clé Publique Live (pk_live_...)</label>
                        <input type="text" class="form-control" id="public_key" name="public_key"
                               value="{$stripe_config.public_key|default:''|escape}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold" for="secret_key">Clé Secrète Live (sk_live_...)</label>
                        <input type="password" class="form-control" id="secret_key" name="secret_key"
                               value="{$stripe_config.secret_key|default:''|escape}" autocomplete="new-password">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-bold" for="webhook_secret">Clé Secrète du Webhook Live (whsec_...)</label>
                        <input type="text" class="form-control" id="webhook_secret" name="webhook_secret"
                               value="{$stripe_config.webhook_secret|default:''|escape}">
                    </div>
                </div>

                <div class="alert alert-light border small mb-4">
                    <i class="bi bi-info-circle me-1 text-primary"></i>
                    <strong>URL du Webhook à déclarer dans Stripe :</strong><br>
                    <code class="user-select-all">{$webhook_url|escape}</code><br>
                    Événements recommandés : <code>checkout.session.completed</code>, <code>checkout.session.expired</code>, <code>checkout.session.async_payment_failed</code>.
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i> Sauvegarder
                    </button>
                </div>
            </form>
        </div>
    </div>

    {* --- PAIEMENT TEST AUTONOME (HORS MAGIXCARTPAY) --- *}
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white py-3">
            <h6 class="m-0 fw-bold text-warning-emphasis">
                <i class="bi bi-lightning-charge me-1"></i> Test rapide (hors panier)
            </h6>
        </div>
        <div class="card-body p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="small text-muted">
                Lance une session Stripe Checkout de <strong>1,00 €</strong> signée côté serveur, même si la liaison <code>Magixcartpay</code> est désactivée.
                {if $current_mode != 'test'}
                    <div class="text-danger fw-bold mt-1">Attention : vous êtes actuellement en mode LIVE.</div>
                {/if}
            </div>
            <form action="{$test_pay_url|escape}" method="post" target="_blank" class="m-0">
                <input type="hidden" name="impulsive_amount" value="1.00">
                <input type="hidden" name="impulsive_product_name" value="Test Paiement Stripe (Admin)">
                <input type="hidden" name="impulsive_admin_test" value="1">
                <input type="hidden" name="impulsive_sig" value="{$test_pay_sig|escape}">
                <button type="submit" class="btn btn-outline-warning text-dark fw-bold">
                    <i class="bi bi-play-circle me-1"></i> Tester un paiement (1,00 €)
                </button>
            </form>
        </div>
    </div>

    {* --- HISTORIQUE RÉCENT --- *}
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3">
            <h6 class="m-0 fw-bold text-primary">Dernières transactions Stripe</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                    <tr>
                        <th class="px-3">Référence</th>
                        <th>Session Stripe</th>
                        <th>Client</th>
                        <th class="text-end">Montant</th>
                        <th class="text-center">Mode</th>
                        <th class="text-center">Statut</th>
                        <th class="px-3 text-end">Date</th>
                    </tr>
                    </thead>
                    <tbody>
                    {foreach from=$stripe_history item=row}
                        <tr>
                            <td class="px-3 fw-bold">{$row.order_ref|escape}</td>
                            <td class="font-monospace text-muted">{$row.stripe_session_id|escape}</td>
                            <td>{$row.customer_email|default:'—'|escape}</td>
                            <td class="text-end fw-bold">{$row.amount|number_format:2:',':' '} €</td>
                            <td class="text-center">
                                <span class="badge {if $row.mode == 'live'}bg-success{else}bg-warning text-dark{/if}">
                                    {$row.mode|default:'live'|upper}
                                </span>
                            </td>
                            <td class="text-center">
                                {if $row.status == 'paid'}
                                    <span class="badge bg-success">Payée</span>
                                {elseif $row.status == 'pending'}
                                    <span class="badge bg-secondary">En attente</span>
                                {elseif $row.status == 'canceled'}
                                    <span class="badge bg-warning text-dark">Annulée</span>
                                {else}
                                    <span class="badge bg-danger">Échouée</span>
                                {/if}
                            </td>
                            <td class="px-3 text-end text-muted">{$row.date_register|escape}</td>
                        </tr>
                        {foreachelse}
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">Aucune transaction enregistrée.</td>
                        </tr>
                    {/foreach}
                    </tbody>
                </table>
            </div>
        </div>
    </div>
{/block}

{block name="javascripts" append}
    <script src="templates/js/MagixFormTools.min.js?v={$smarty.now}"></script>
    <script>
        {literal}
        document.addEventListener('DOMContentLoaded', function() {
            new MagixFormTools();
        });
        {/literal}
    </script>
{/block}