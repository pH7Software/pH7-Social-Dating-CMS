<div class="profile_desc">
    {if !empty($punchline)}
        <div class="punchline">{punchline}</div>
    {/if}

    {if !empty($description)}
        <div itemprop="description" class="quote italic">{description}</div>
        {if empty($studio_sample)}
            <div class="ad_336_280">
                {designModel.ad(336, 280)}
            </div>
        {/if}
    {/if}
</div>
