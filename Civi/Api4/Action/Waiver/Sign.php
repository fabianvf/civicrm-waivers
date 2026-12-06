<?php
declare(strict_types = 1);

namespace Civi\Api4\Action\Waiver;

use Civi\Api4\Generic\AbstractAction;
use Civi\Api4\Generic\Result;
use Civi\Waivers\Signing;
use CRM_Waivers_ExtensionUtil as E;

/**
 * Records a signature against the version in force, for sites that draw
 * their own form. (The FormBuilder elements are the other way in; both use
 * Civi\Waivers\Signing, where every rule is.)
 *
 * The hash must be that version's, so a signature is never made against
 * wording the signer didn't see. The signer is matched to a contact by the
 * site's unsupervised dedupe rule, or added.
 *
 * Returns the activity id, the link to the signed copy, and the last day
 * the signature is good for.
 *
 * @method $this setName(string $name)
 * @method $this setHash(string $hash)
 * @method $this setInitials(array $initials)
 * @method $this setSigner(array $signer)
 * @method $this setChildren(array $children)
 * @method $this setSignature(string $signature)
 * @method $this setAgree(bool $agree)
 */
class Sign extends AbstractAction {

  /**
   * The waiver's name.
   * @var string
   * @required
   */
  protected $name;

  /**
   * The hash of the text the signer saw: `hash` or `guardian_hash` from
   * Waiver.text.
   * @var string
   * @required
   */
  protected $hash;

  /**
   * Initials by clause number.
   * @var array
   */
  protected $initials = [];

  /**
   * name and email; dob (YYYY-MM-DD) if the waiver asks it, otherwise
   * of_age (TRUE); phone; emergency_name and emergency_phone.
   * @var array
   * @required
   */
  protected $signer;

  /**
   * Each child's name and dob (YYYY-MM-DD).
   * @var array
   */
  protected $children = [];

  /**
   * The signer's typed name.
   * @var string
   * @required
   */
  protected $signature;

  /**
   * @var bool
   */
  protected $agree = FALSE;

  public function _run(Result $result) {
    $checked = Signing::check($this->name, [
      'hash' => $this->hash,
      'initials' => $this->initials,
      'signer' => $this->signer,
      'children' => $this->children,
      'signature' => $this->signature,
      'agree' => $this->agree,
    ]);
    $result[] = Signing::record($checked, $this->contact($checked['signer']));
  }

  /**
   * The signer's contact: the match by the site's unsupervised dedupe rule,
   * or someone new. Details on an existing contact are left as they are;
   * what the signer typed is in the signed record.
   */
  private function contact(array $s): int {
    $parts = preg_split('/\s+/', $s['name']);
    $last = count($parts) > 1 ? array_pop($parts) : '';
    $values = ['first_name' => implode(' ', $parts), 'last_name' => $last, 'email_primary.email' => $s['email']];
    $match = \Civi\Api4\Contact::getDuplicates(FALSE)
      ->setDedupeRule('Individual.Unsupervised')
      ->setValues($values)
      ->execute()->first();
    if ($match) {
      return (int) $match['id'];
    }
    return (int) \Civi\Api4\Contact::create(FALSE)->setValues($values + array_filter([
      'contact_type' => 'Individual',
      'birth_date' => $s['dob'] ?? NULL,
      'phone_primary.phone' => $s['phone'] ?? NULL,
      'source' => E::ts('Waiver: %1', [1 => $this->name]),
    ]))->execute()->first()['id'];
  }

}
