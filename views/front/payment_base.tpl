{stripe_direct_signature amount="5.00" name="Guide PDF Exclusif" assign="stripe_sig"}
<form action="/{$current_lang.iso_lang|default:'fr'}/magixstripe?action=pay" method="post">
    <input type="hidden" name="impulsive_amount" value="5.00">
    <input type="hidden" name="impulsive_product_name" value="Guide PDF Exclusif">
    <input type="hidden" name="impulsive_sig" value="{$stripe_sig|escape}">

    <button type="submit" class="btn btn-success">Acheter ce PDF pour 5 €</button>
</form>
