{extends file="layout.tpl"}

{block name="article:content"}
    <section class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4 p-md-5 text-center">
                        {if !empty($stripe_history) && ($stripe_history.status|default:'') == 'paid'}
                            <div class="text-success mb-3">
                                <i class="bi bi-check-circle-fill display-4"></i>
                            </div>
                            <h1 class="h3 mb-2">Merci, votre paiement est confirmé</h1>
                            <p class="text-muted mb-4">Votre transaction a bien été enregistrée via Stripe.</p>
                        {elseif !empty($stripe_history) && ($stripe_history.status|default:'') == 'pending'}
                            <div class="text-primary mb-3">
                                <i class="bi bi-hourglass-split display-4"></i>
                            </div>
                            <h1 class="h3 mb-2">Paiement en cours de validation</h1>
                            <p class="text-muted mb-4">Stripe traite actuellement votre confirmation. Rechargez cette page dans quelques instants si le statut ne s'est pas encore mis à jour.</p>
                        {else}
                            <div class="text-warning mb-3">
                                <i class="bi bi-info-circle-fill display-4"></i>
                            </div>
                            <h1 class="h3 mb-2">Retour de paiement enregistré</h1>
                            <p class="text-muted mb-4">Impossible de retrouver les détails de cette session pour le moment.</p>
                        {/if}

                        {if !empty($stripe_history)}
                            {if ($stripe_history.mode|default:'') == 'test'}
                                <div class="mb-3">
                                    <span class="badge bg-warning text-dark">Mode Test (aucun débit réel)</span>
                                </div>
                            {/if}

                            <div class="bg-light rounded p-3 text-start mb-4 small">
                                <dl class="row mb-0 g-2">
                                    <dt class="col-sm-4 text-muted">Référence</dt>
                                    <dd class="col-sm-8 fw-bold mb-0">{$stripe_history.order_ref|escape}</dd>

                                    <dt class="col-sm-4 text-muted">Montant</dt>
                                    <dd class="col-sm-8 fw-bold mb-0">{$stripe_history.amount|number_format:2:',':' '} €</dd>

                                    <dt class="col-sm-4 text-muted">Statut</dt>
                                    <dd class="col-sm-8 mb-0">
                                        {if ($stripe_history.status|default:'') == 'paid'}
                                            <span class="badge bg-success">Payée</span>
                                        {elseif ($stripe_history.status|default:'') == 'pending'}
                                            <span class="badge bg-secondary">En attente</span>
                                        {elseif ($stripe_history.status|default:'') == 'canceled'}
                                            <span class="badge bg-warning text-dark">Annulée</span>
                                        {else}
                                            <span class="badge bg-danger">Échouée</span>
                                        {/if}
                                    </dd>

                                    {if !empty($stripe_history.customer_email)}
                                        <dt class="col-sm-4 text-muted">E-mail</dt>
                                        <dd class="col-sm-8 mb-0 text-break">{$stripe_history.customer_email|escape}</dd>
                                    {/if}

                                    {if !empty($stripe_history.date_register)}
                                        <dt class="col-sm-4 text-muted">Date</dt>
                                        <dd class="col-sm-8 mb-0">{$stripe_history.date_register|escape}</dd>
                                    {/if}

                                    {if !empty($stripe_history.stripe_session_id)}
                                        <dt class="col-sm-4 text-muted">Session Stripe</dt>
                                        <dd class="col-sm-8 mb-0 font-monospace text-muted text-break">{$stripe_history.stripe_session_id|escape}</dd>
                                    {/if}
                                </dl>
                            </div>
                        {/if}

                        <a href="{$home_url|default:'/'|escape}" class="btn btn-primary px-4">
                            <i class="bi bi-arrow-left me-1"></i> Retour à l'accueil
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
{/block}
