{* A signature as it was signed (CRM_Waivers_Page_Copy). *}
{* {ts} only looks in this extension's translations inside crmScope. *}
{crmScope extensionKey="waivers"}
<div class="crm-waivers-copy">
  {if !$copy.record_intact || !$copy.text_intact}
    <div class="messages status crm-error">
      {if !$copy.text_intact}{ts}The waiver text no longer matches what was signed.{/ts}{/if}
      {if !$copy.record_intact}{ts}This signature has been changed since it was signed.{/ts}{/if}
    </div>
  {/if}
  {if $copy.version}
    <h2>{$copy.version.title|escape}</h2>
    <p class="crm-waivers-muted">{ts 1=$copy.version.version|escape}Version %1.{/ts}</p>
    {if $copy.version.intro}<p>{$copy.version.intro|escape|nl2br}</p>{/if}
    <ol class="crm-waivers-clauses">
      {foreach from=$copy.clauses key=n item=c}
        <li>
          <strong>{$n}. {$c.title|escape}</strong>
          <p>{$c.text|escape|nl2br}</p>
          <p class="crm-waivers-initials">{ts}Initialled:{/ts} {$copy.record.initials[$n]|escape}</p>
        </li>
      {/foreach}
    </ol>
    {if $copy.record.children}
      <p><strong>{ts}Signed for these children:{/ts}</strong>
        {foreach from=$copy.record.children item=k name=kids}{$k.name|escape} ({ts 1=$k.dob|escape}born %1{/ts}){if !$smarty.foreach.kids.last}, {/if}{/foreach}
      </p>
    {/if}
    <p><strong>{$copy.version.agreement|escape|nl2br}</strong></p>
  {/if}
  <dl class="crm-waivers-signed">
    <dt>{ts}Signed{/ts}</dt><dd>{$copy.record.signature|escape}</dd>
    <dt>{ts}When{/ts}</dt><dd>{$copy.signed|escape}</dd>
    <dt>{ts}Email{/ts}</dt><dd>{$copy.record.signer.email|escape}</dd>
    {if $copy.record.signer.dob}<dt>{ts}Born{/ts}</dt><dd>{$copy.record.signer.dob|escape}</dd>{/if}
    {if $copy.record.signer.emergency_name}<dt>{ts}Emergency contact{/ts}</dt><dd>{$copy.record.signer.emergency_name|escape}, {$copy.record.signer.emergency_phone|escape}</dd>{/if}
  </dl>
  <p class="crm-waivers-muted">
    {ts}Signed electronically.{/ts}
    {ts}Text hash (SHA-256):{/ts} <code>{$copy.record.text_hash|escape}</code><br>
    {ts}Signature hash (SHA-256):{/ts} <code>{$copy.record_hash|escape}</code>
  </p>
</div>
{/crmScope}
