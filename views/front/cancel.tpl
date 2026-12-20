{extends file="layout.tpl"}

{block name="article:content"}
    <section class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4 p-md-5 text-center">
                        <div class="text-warning mb-3">
                            <i class="bi bi-x-circle-fill display-4"></i>
                        </div>
                        <h1 class="h3 mb-2">Paiement annulé</h1>
                        <p class="text-muted mb-3">Aucun montant n'a été débité. Vous pouvez réessayer à tout moment.</p>

                        {if !empty($order_ref)}
                            <p class="small text-muted mb-4">Référence : <strong>{$order_ref|escape}</strong></p>
                        {/if}

                        <a href="{$home_url|default:'/'|escape}" class="btn btn-outline-secondary px-4">
                            <i class="bi bi-arrow-left me-1"></i> Retour à l'accueil
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
{/block}