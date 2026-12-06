<?php
declare(strict_types = 1);

namespace Civi\Waivers;

use PHPUnit\Framework\TestCase;

final class ClauseTextTest extends TestCase {

  public function testParse(): void {
    $text = "\n## Risks\nClimbing is dangerous.\nVery.\n\n\n\n## Release \r\nI release them.\n\nAll of them.\n";
    $this->assertSame([
      ['title' => 'Risks', 'text' => "Climbing is dangerous.\nVery."],
      ['title' => 'Release', 'text' => "I release them.\n\nAll of them."],
    ], ClauseText::parse($text));
  }

  public function testRoundTrip(): void {
    $clauses = [['title' => 'A', 'text' => "One.\n\nTwo."], ['title' => 'B', 'text' => 'Three.']];
    $this->assertSame($clauses, ClauseText::parse(ClauseText::format($clauses)));
  }

  public function testEmpty(): void {
    $this->assertSame([], ClauseText::parse("  \n"));
  }

  public function testHashInsideTextIsKept(): void {
    $this->assertSame([['title' => 'A', 'text' => 'Call #1 first; ## is fine mid-line.']], ClauseText::parse("## A\nCall #1 first; ## is fine mid-line."));
  }

  public function testTextBeforeTheFirstTitle(): void {
    $this->expectExceptionMessage('text before the first one');
    ClauseText::parse("Intro\n## A\nText");
  }

  public function testClauseWithoutText(): void {
    $this->expectExceptionMessage('"A" has no text');
    ClauseText::parse("## A\n\n## B\nText");
  }

  public function testClauseWithoutTitle(): void {
    $this->expectExceptionMessage('no title');
    ClauseText::parse("##\nText");
  }

}
