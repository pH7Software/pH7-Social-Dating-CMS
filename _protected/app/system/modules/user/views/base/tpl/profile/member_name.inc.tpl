<p>
    <span class="bold">{lang 'First name:'}</span>
    <span class="italic">
        {if !empty($studio_sample)}
            {first_name}
        {else}
            <a itemprop="name" href="{{ $design->url('user','browse','index', '?country='.$country_code.'&first_name='.$first_name) }}">
                {first_name}
            </a>
        {/if}
    </span>
</p>
<div class="break"></div>
