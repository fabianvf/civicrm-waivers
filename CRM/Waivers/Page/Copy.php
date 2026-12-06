<?php
declare(strict_types = 1);

use Civi\Waivers\Rules;
use CRM_Waivers_ExtensionUtil as E;

/**
 * civicrm/waiver/copy?t=<token>: a signature, shown as it was signed. The
 * text comes from the published version, the rest from the signed record,
 * and both hashes are checked again, so the page says if either has been
 * changed since. The token (url()) names one signature; nothing else opens
 * this page.
 */
class CRM_Waivers_Page_Copy extends CRM_Core_Page {

  private const SCOPE = 'waiver-copy';

  /**
   * A link for the signer to keep: signed with the site's key, naming the
   * signature, good for 25 years (a child's claim can outlast their
   * childhood). Rotating CiviCRM's JWT key breaks every link sent.
   */
  public static function url(int $activityId): string {
    $jwt = \Civi::service('crypto.jwt')->encode([
      'exp' => \CRM_Utils_Time::time() + 25 * 365 * 86400,
      'sub' => "activity:$activityId",
      'scope' => self::SCOPE,
    ]);
    return (string) \Civi::url('frontend://civicrm/waiver/copy', 'a')->addQuery(['t' => $jwt]);
  }

  public function run() {
    $signature = self::signature((string) CRM_Utils_Request::retrieveValue('t', 'String'));
    if (!$signature) {
      CRM_Utils_System::sendResponse(new \GuzzleHttp\Psr7\Response(404, [], E::ts('This link to a signed waiver is not valid.')));
    }
    CRM_Utils_System::setTitle(E::ts('Signed: %1', [1 => $signature['subject']]));
    $this->assign('copy', $signature);
    Civi::resources()->addStyleFile(E::LONG_NAME, 'css/waivers.css');
    parent::run();
  }

  /**
   * The signature a token names, put back together, or NULL.
   */
  public static function signature(string $token): ?array {
    try {
      $claims = \Civi::service('crypto.jwt')->decode($token);
    }
    catch (\Throwable $e) {
      return NULL;
    }
    if (($claims['scope'] ?? '') !== self::SCOPE || !preg_match('/^activity:(\d+)$/', $claims['sub'] ?? '', $m)) {
      return NULL;
    }
    return self::load((int) $m[1]);
  }

  /**
   * A signature with its version's text, and whether both still hash to
   * what was recorded.
   */
  public static function load(int $activityId): ?array {
    $a = \Civi\Api4\Activity::get(FALSE)
      ->addSelect('subject', 'activity_date_time', 'waiver_signature.*')
      ->addWhere('id', '=', $activityId)
      ->addWhere('activity_type_id:name', '=', 'waiver_signature')
      ->execute()->first();
    if (!$a) {
      return NULL;
    }
    $json = (string) $a['waiver_signature.record'];
    $record = json_decode($json, TRUE) ?: [];
    $version = \Civi\Api4\WaiverVersion::get(FALSE)->addWhere('id', '=', $a['waiver_signature.version'])->execute()->first();
    $withGuardian = !empty($record['children']);
    $textHash = $version ? Rules::hash($version, $withGuardian) : NULL;
    return [
      'subject' => $a['subject'],
      'record' => $record,
      // For people; the record keeps the exact time with its offset.
      'signed' => empty($record['signed_at']) ? '' : (new \DateTimeImmutable($record['signed_at']))->format('F j, Y, g:i a T'),
      'version' => $version,
      'clauses' => $version ? Rules::clauses($version, $withGuardian) : [],
      'record_intact' => hash_equals((string) $a['waiver_signature.record_hash'], Rules::recordHash($json)),
      'text_intact' => $textHash !== NULL && hash_equals($textHash, (string) ($record['text_hash'] ?? ''))
        && hash_equals($textHash, (string) $version[$withGuardian ? 'guardian_text_hash' : 'text_hash']),
      'record_hash' => $a['waiver_signature.record_hash'],
    ];
  }

}
