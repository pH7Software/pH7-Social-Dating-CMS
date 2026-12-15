<div class="left col-lg-4">
    {if $is_photo_required}
        {include 'progressbar.inc.tpl'}
    {/if}
    {{ $avatarDesign->lightBox() }}
    {{ JoinForm::step4() }}
</div>

<div class="right col-lg-4 ad_336_280">
    {designModel.ad(336, 280)}
</div>
