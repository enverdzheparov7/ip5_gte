{if $product.product_id}
    {assign var="steps" value=fn_ip5_gte_get_steps_with_products($product.product_id, $smarty.const.CART_LANGUAGE)}
{else}
    {assign var="steps" value=[]}
{/if}

{* {$steps|fn_print_r} *}

{assign var="steps_count" value=0}
{foreach $steps as $s}
    {if !empty($s.selected_product)}
        {assign var="steps_count" value=$steps_count+1}
    {/if}
{/foreach}

{if $steps_count == 0}
    {$hide_wrapper = true}
{else}

    {if $steps_count == 1}
        {assign var="word" value=__("ip5_gte.word_step_dative_sg")}
    {else}
        {assign var="word" value=__("ip5_gte.word_steps_dative_pl")}
    {/if}

    <div class="ip5-gte">
        {if $steps_count == 1}
            <div class="ip5-gte__lead">{__("ip5_gte.follow_one_step")}</div>
        {else}
            <div class="ip5-gte__lead">{__("ip5_gte.follow_n_steps", ["[n]" => $steps_count])}</div>
        {/if}

        <div class="show-me-more-grid">
            <div class="grid-list">

                {foreach $steps as $s name=gte}
                    {if $s.selected_product}
                        {assign var="product" value=$s.selected_product}
                        {assign var="obj_id" value=$product.product_id}
                        {assign var="obj_prefix" value="ip5gte_`$s.step_id`_"}
                        {$product.min_qty = $product.ip5_gte_amount|default:1}
                        {$product.qty_step = $product.min_qty}

                        <div class="ip5-gte__step ty-column4">
                            <div class="ty-subheader ip5-gte__title">
                                <em>{__("ip5_gte.step")} {$smarty.foreach.gte.iteration}</em>
                                <span>{$s.step_name}</span>
                            </div>

                            {include file="common/product_data.tpl" product=$product obj_prefix=$obj_prefix is_grid=true details_page=false hide_form=false show_price=true show_old_price=true show_list_discount=true show_discount_label=true show_product_labels=true show_sku=false show_features=false show_rating=true show_add_to_cart=true but_role="action"}

                            <div class="ty-grid-list__item ty-quick-view-button__wrapper">
                                {assign var="form_open" value="form_open_`$obj_id`"}
                                {$smarty.capture.$form_open nofilter}

                                <div class="ty-grid-list__image">
                                    {include file="views/products/components/product_icon.tpl" product=$product show_gallery=false}

                                    <div class="prod_label">
                                        {assign var="discount_label" value="discount_label_`$obj_prefix``$obj_id`"}
                                        {$smarty.capture.$discount_label nofilter}
                                    </div>
                                </div>

                                <div class="ty-grid-list__price">
                                    {assign var="old_price" value="old_price_`$obj_id`"}
                                    {if $smarty.capture.$old_price|trim}{$smarty.capture.$old_price nofilter}{/if}

                                    {assign var="price" value="price_`$obj_id`"}
                                    {$smarty.capture.$price nofilter}

                                    {assign var="clean_price" value="clean_price_`$obj_id`"}
                                    {$smarty.capture.$clean_price nofilter}

                                    {assign var="list_discount" value="list_discount_`$obj_id`"}
                                    {$smarty.capture.$list_discount nofilter}
                                </div>

                                <div class="ip5-list__addition cm-reload-{$obj_id}" id="wish_list_{$obj_id}">
                                    {assign var="wishlist_products" value=$smarty.session.wishlist.products}
                                    {assign var="in_wishlist_flag" value=false}
                                    {foreach from=$wishlist_products item="item"}
                                        {if $item.product_id == $obj_id}
                                            {assign var="in_wishlist_flag" value=true}
                                        {/if}
                                    {/foreach}
                                    {if !$hide_wishlist_button}
                                        {include file="addons/wishlist/views/wishlist/components/add_to_wishlist.tpl"
                                            but_id="button_wishlist_`$obj_prefix``$product.product_id`"
                                            but_name="dispatch[wishlist.add..`$product.product_id`]"
                                            but_text="В избранное"
                                            but_meta="ty-btn__tertiary ty-add-to-wish ty-product-block__btn {if $in_wishlist_flag}has_inwishlist{/if}"
                                        }
                                    {/if}
                                    <!--wish_list_{$obj_id}-->
                                </div>

                                <div class="ty-grid-list__item-name">
                                    {assign var="name" value="name_$obj_id"}
                                    <bdi>
                                        <a href="{"products.view?product_id=`$product.product_id`"|fn_url}"
                                           class="product-title"
                                           title="{$product.promo_text|strip_tags}">
                                           {$product.promo_text|strip_tags nofilter} {$product.product nofilter}
                                        </a>
                                    </bdi>
                                </div>

                                <div class="rating_and_features-variant">
                                    {assign var="rating" value="rating_$obj_id"}
                                    {if $smarty.capture.$rating && $product.reviews_count > 0}
                                        <div class="grid-list__rating">
                                            {$product.average_rating|round:2}<span>({$product.reviews_count|round:1})</span>
                                        </div>
                                    {/if}

                                    <div class="features-item">
                                        {foreach from=$product|fn_get_product_features_list item=feature}
                                            {if $feature.display_on_catalog == 'Y' && $feature.feature_id == '41'}
                                                <span class="variant">
                                                    {foreach from=$feature.variants item="fvariant" name="ffev"}
                                                        {$fvariant.variant|default:$fvariant.value}{if !$smarty.foreach.ffev.last}, {/if}
                                                    {/foreach}
                                                </span>
                                            {/if}
                                        {/foreach}
                                    </div>
                                </div>

                                <div class="ty-grid-list__control">
                                    {assign var="add_to_cart" value="add_to_cart_`$obj_id`"}
                                    {$smarty.capture.$add_to_cart nofilter}
                                </div>

                                {assign var="form_close" value="form_close_`$obj_id`"}
                                {$smarty.capture.$form_close nofilter}
                            </div>
                        </div>
                    {/if}
                {/foreach}

            </div>
        </div>
    </div>
{/if}