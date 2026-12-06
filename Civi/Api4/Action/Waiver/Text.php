<?php
declare(strict_types = 1);

namespace Civi\Api4\Action\Waiver;

use Civi\Api4\Generic\AbstractAction;
use Civi\Api4\Generic\Result;
use Civi\Waivers\Rules;
use Civi\Waivers\Signing;

/**
 * The waiver in force, for showing a signer: its settings and the current
 * version's text, with each clause's number and the two hashes a signature
 * must be made against (without and with the guardian clauses). Nothing if
 * the waiver doesn't exist, is disabled, or has no published version yet.
 *
 * @method $this setName(string $name)
 */
class Text extends AbstractAction {

  /**
   * The waiver's name.
   * @var string
   * @required
   */
  protected $name;

  public function _run(Result $result) {
    $w = Signing::waiver($this->name);
    $v = $w ? \CRM_Waivers_BAO_WaiverVersion::current((int) $w['id']) : NULL;
    if (!$v) {
      return;
    }
    $clauses = Rules::clauses($v, TRUE);
    $own = count($v['clauses']);
    $result[] = [
      'name' => $w['name'],
      'title' => $w['title'],
      'description' => $w['description'],
      'adult_age' => (int) $w['adult_age'],
      'max_children' => (int) $w['max_children'],
      'ask_dob' => (bool) $w['ask_dob'],
      'ask_phone' => (bool) $w['ask_phone'],
      'ask_emergency' => (bool) $w['ask_emergency'],
      'expires' => $w['expires'],
      'version_id' => $v['id'],
      'version' => $v['version'],
      'heading' => $v['title'],
      'intro' => $v['intro'],
      'clauses' => array_map(fn($n) => ['number' => $n] + $clauses[$n], range(1, $own)),
      'guardian_clauses' => $w['max_children'] && count($clauses) > $own ? array_map(fn($n) => ['number' => $n] + $clauses[$n], range($own + 1, count($clauses))) : [],
      'agreement' => $v['agreement'],
      'hash' => $v['text_hash'],
      'guardian_hash' => $v['guardian_text_hash'],
    ];
  }

}
