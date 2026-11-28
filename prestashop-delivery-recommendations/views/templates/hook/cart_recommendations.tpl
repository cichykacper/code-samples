{if !empty($recommendedProducts)}
    <section class="dr-slider-section">
        <h5 class="dr-slider-title">
            {l s='Inne produkty dostępne na wybrany termin wysyłki:' mod='deliveryrecommendations'}
        </h5>

        <div class="dr-slider-track js-dr-slider">
            {foreach from=$recommendedProducts item=product}
                <article class="dr-product-card">
                    <a href="{$product.url|escape:'html':'UTF-8'}" class="dr-product-link"
                        data-product-id="{$product.id_product|intval}"
                        data-combination-id="{$product.id_product_attribute|intval}">
                        {if !empty($product.image_url)}
                            <img src="{$product.image_url|escape:'html':'UTF-8'}" alt="{$product.name|escape:'html':'UTF-8'}"
                                loading="lazy" />
                        {/if}
                        <span class="dr-product-name">
                            {$product.name|escape:'html':'UTF-8'}
                        </span>
                    </a>
                </article>
            {/foreach}
        </div>

        <button type="button" class="dr-nav-prev js-dr-prev" aria-label="{l s='Poprzedni' mod='deliveryrecommendations'}">
            &lsaquo;
        </button>
        <button type="button" class="dr-nav-next js-dr-next" aria-label="{l s='Następny' mod='deliveryrecommendations'}">
            &rsaquo;
        </button>
    </section>
{/if}