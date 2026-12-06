{* The signing form (CRM_Waivers_Page_Sign; js/sign.js posts it). *}
{* {ts} only looks in this extension's translations inside crmScope. *}
{crmScope extensionKey="waivers"}
<div class="crm-waivers-sign">
  {if $waiver.description}<p class="crm-waivers-description">{$waiver.description|escape|nl2br}</p>{/if}
  <form id="crm-waivers-form" novalidate>
    <h2>{$waiver.heading|escape}</h2>
    {if $waiver.intro}<p>{$waiver.intro|escape|nl2br}</p>{/if}
    <ol class="crm-waivers-clauses">
      {foreach from=$waiver.clauses item=c}
        <li>
          <h3>{$c.number}. {$c.title|escape}</h3>
          <p>{$c.text|escape|nl2br}</p>
          <label class="crm-waivers-initial">{ts}Initials{/ts} <input type="text" class="crm-form-text" data-clause="{$c.number}" maxlength="8" autocomplete="off" required></label>
        </li>
      {/foreach}
    </ol>

    <fieldset>
      <legend>{ts}Your details{/ts}</legend>
      <div class="crm-waivers-fields">
        <label>{ts}Full name{/ts} <input type="text" class="crm-form-text" name="name" autocomplete="name" required></label>
        <label>{ts}Email{/ts} <input type="email" class="crm-form-text" name="email" autocomplete="email" required>
          <span class="description">{ts}Your signed copy is sent here.{/ts}</span></label>
        {if $waiver.ask_dob}
          <label>{ts}Date of birth{/ts} <input type="date" class="crm-form-date" name="dob" autocomplete="bday" required>
            <span class="description">{ts 1=$waiver.adult_age}You must be %1 or older.{/ts}{if $waiver.max_children} {ts}A parent or guardian signs for anyone younger.{/ts}{/if}</span></label>
        {/if}
        {if $waiver.ask_phone}
          <label>{ts}Phone{/ts} <input type="tel" class="crm-form-text" name="phone" autocomplete="tel" required></label>
        {/if}
        {if $waiver.ask_emergency}
          <label>{ts}Emergency contact{/ts} <input type="text" class="crm-form-text" name="emergency_name" required></label>
          <label>{ts}Their phone{/ts} <input type="tel" class="crm-form-text" name="emergency_phone" required></label>
        {/if}
      </div>
      {if !$waiver.ask_dob}
        <label class="crm-waivers-check"><input type="checkbox" name="of_age"> {ts 1=$waiver.adult_age}I am %1 or older{/ts}</label>
      {/if}
    </fieldset>

    {if $waiver.guardian_clauses}
      <label class="crm-waivers-check"><input type="checkbox" id="crm-waivers-has-children"> {ts 1=$waiver.adult_age}I'm also signing for my children under %1{/ts}</label>
      <div id="crm-waivers-children" hidden>
        <ol class="crm-waivers-clauses">
          {foreach from=$waiver.guardian_clauses item=c}
            <li>
              <h3>{$c.number}. {$c.title|escape}</h3>
              <p>{$c.text|escape|nl2br}</p>
              <label class="crm-waivers-initial">{ts}Initials{/ts} <input type="text" class="crm-form-text" data-clause="{$c.number}" data-guardian maxlength="8" autocomplete="off"></label>
            </li>
          {/foreach}
        </ol>
        <div id="crm-waivers-child-rows"></div>
        <button type="button" class="btn btn-secondary" id="crm-waivers-add-child">{ts}Add a child{/ts}</button>
        <template id="crm-waivers-child">
          <div class="crm-waivers-fields crm-waivers-child">
            <label>{ts}Child's full name{/ts} <input type="text" class="crm-form-text" data-child="name"></label>
            <label>{ts}Child's date of birth{/ts} <input type="date" class="crm-form-date" data-child="dob"></label>
          </div>
        </template>
      </div>
    {/if}

    <fieldset>
      <legend>{ts}Sign{/ts}</legend>
      <p><strong>{$waiver.agreement|escape|nl2br}</strong></p>
      <label>{ts}Type your full name{/ts} <input type="text" class="crm-form-text crm-waivers-signature" name="signature" autocomplete="off" required></label>
      <label class="crm-waivers-check"><input type="checkbox" name="agree"> {ts}I agree{/ts}</label>
    </fieldset>
    <div id="crm-waivers-message" role="status"></div>
    <button type="submit" class="btn btn-primary" id="crm-waivers-submit">{ts}Sign{/ts}</button>
    <p class="crm-waivers-muted">{ts 1=$waiver.version|escape}Version %1{/ts}</p>
  </form>
  <div id="crm-waivers-done" class="messages status" hidden></div>
</div>
{/crmScope}
