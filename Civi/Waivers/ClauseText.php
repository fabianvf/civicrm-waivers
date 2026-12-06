<?php
declare(strict_types = 1);

namespace Civi\Waivers;

/**
 * Clauses as people write them in the version form: each starts with a
 * line "## Title", and everything up to the next such line is its text.
 *
 *   ## The activities are dangerous
 *   I understand that climbing can cause serious injury.
 *
 *   ## I release the owners
 *   ...
 */
final class ClauseText {

  /**
   * @return array
   *   [['title' => ..., 'text' => ...], ...]
   *
   * @throws \InvalidArgumentException
   *   If there is text before the first title, or a clause has no text.
   */
  public static function parse(string $text): array {
    $clauses = [];
    $text = str_replace("\r\n", "\n", $text);
    foreach (preg_split('/^##[ \t]*/m', $text) as $i => $chunk) {
      if ($i === 0) {
        if (trim($chunk) !== '') {
          throw new \InvalidArgumentException('Start each clause with a line "## Title". There is text before the first one.');
        }
        continue;
      }
      [$title, $body] = array_pad(explode("\n", $chunk, 2), 2, '');
      $title = trim($title);
      $body = trim(preg_replace("/\n{3,}/", "\n\n", $body));
      if ($title === '' || $body === '') {
        throw new \InvalidArgumentException($title === '' ? 'A clause has "##" with no title.' : "The clause \"$title\" has no text.");
      }
      $clauses[] = ['title' => $title, 'text' => $body];
    }
    return $clauses;
  }

  public static function format(array $clauses): string {
    return implode("\n\n", array_map(fn($c) => "## {$c['title']}\n{$c['text']}", $clauses));
  }

}
