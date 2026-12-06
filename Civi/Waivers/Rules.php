<?php
declare(strict_types = 1);

namespace Civi\Waivers;

/**
 * The rules that decide what a signature means: the exact text signed, its
 * hash, the hash of the whole signed record, when a signature runs out, and
 * ages. Plain PHP with no CiviCRM calls, so the unit tests pin them down.
 *
 * Changing how any of these build their output changes the hash of every
 * published version and signature, and old ones would no longer verify.
 * Don't, without a new format version.
 */
final class Rules {

  /**
   * The text a signer agrees to, as one string: heading and version,
   * introduction, the numbered clauses (with the guardian clauses after
   * the others when signing for children), and the agreement.
   *
   * @param array $v
   *   A version: version, title, intro, clauses, guardian_clauses,
   *   agreement. Clauses are lists of ['title' => ..., 'text' => ...].
   */
  public static function canonicalText(array $v, bool $withGuardian): string {
    $parts = ["{$v['title']} (version {$v['version']})"];
    if (trim((string) ($v['intro'] ?? '')) !== '') {
      $parts[] = $v['intro'];
    }
    foreach (self::clauses($v, $withGuardian) as $n => $c) {
      $parts[] = "$n. {$c['title']}\n{$c['text']}";
    }
    $parts[] = $v['agreement'];
    return implode("\n\n", $parts);
  }

  /**
   * The clauses to initial, keyed by their number from 1.
   */
  public static function clauses(array $v, bool $withGuardian): array {
    $all = array_merge($v['clauses'] ?? [], $withGuardian ? ($v['guardian_clauses'] ?? []) : []);
    return $all ? array_combine(range(1, count($all)), array_values($all)) : [];
  }

  public static function hash(array $v, bool $withGuardian): string {
    return hash('sha256', self::canonicalText($v, $withGuardian));
  }

  /**
   * The signed record as stored: JSON with sorted keys, so the same record
   * always gives the same string, and so the same hash.
   */
  public static function recordJson(array $record): string {
    $sort = function ($v) use (&$sort) {
      if (!is_array($v)) {
        return $v;
      }
      if (!array_is_list($v)) {
        ksort($v);
      }
      return array_map($sort, $v);
    };
    return json_encode($sort($record), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
  }

  public static function recordHash(string $recordJson): string {
    return hash('sha256', $recordJson);
  }

  /**
   * Whether a waiver's "signatures last" setting is one we understand.
   */
  public static function validExpires(string $expires): bool {
    if (in_array($expires, ['never', 'year'], TRUE)) {
      return TRUE;
    }
    if (preg_match('/^(\d\d)-(\d\d)$/', $expires, $m)) {
      return checkdate((int) $m[1], (int) $m[2], 2024);
    }
    try {
      return str_starts_with($expires, 'P') && (bool) new \DateInterval($expires);
    }
    catch (\Exception $e) {
      return FALSE;
    }
  }

  /**
   * The last day (YYYY-MM-DD) a signature made on $signedOn is good for, or
   * NULL if it never runs out.
   *
   * "year": through December 31. "MM-DD": through the next such date, which
   * may be the day of signing. A period: through the day before the same
   * date that much later (signed March 3 for P1Y: good through March 2).
   */
  public static function expiresOn(string $expires, string $signedOn): ?string {
    $year = (int) substr($signedOn, 0, 4);
    if ($expires === 'never') {
      return NULL;
    }
    if ($expires === 'year') {
      return "$year-12-31";
    }
    if (preg_match('/^\d\d-\d\d$/', $expires)) {
      // February 29 counts as the 28th in years without one.
      $on = fn(int $y) => $expires === '02-29' && !checkdate(2, 29, $y) ? "$y-02-28" : "$y-$expires";
      return $on($year) >= $signedOn ? $on($year) : $on($year + 1);
    }
    return (new \DateTimeImmutable($signedOn))->add(new \DateInterval($expires))->modify('-1 day')->format('Y-m-d');
  }

  /**
   * The first day a signature may be deleted (YYYY-MM-DD), or NULL to keep
   * it forever: $keepYears after the later of the day it runs out (the day
   * it was signed, if it never does) and the day the youngest child signed
   * for comes of age. A child's claim usually can't run out before then.
   *
   * @param string[] $childDobs
   */
  public static function deletableFrom(?int $keepYears, string $signedOn, ?string $expiresOn, array $childDobs, int $adultAge): ?string {
    if ($keepYears === NULL) {
      return NULL;
    }
    $from = $expiresOn ?? $signedOn;
    foreach ($childDobs as $dob) {
      $adult = (new \DateTimeImmutable($dob))->modify("+$adultAge years")->format('Y-m-d');
      $from = max($from, $adult);
    }
    return (new \DateTimeImmutable($from))->modify("+$keepYears years +1 day")->format('Y-m-d');
  }

  /**
   * Whole years between a YYYY-MM-DD birth date and $on.
   */
  public static function ageOn(string $dob, string $on): int {
    return (new \DateTimeImmutable($dob))->diff(new \DateTimeImmutable($on))->y;
  }

  public static function validDate(string $date): bool {
    return (bool) preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $date, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
  }

}
