<?php

declare(strict_types=1);

namespace Tests\Unit;

use Codeception\Test\Unit;
use Maze\BodyHtml;
use Maze\MazeImage;
use Maze\NewMazeForm;

class MazeNewMazeFormTest extends Unit
{
    private const string FULL = 'https://b.robnugen.com/art/mazes/2026/2026_nov_30_new_one.jpeg';
    private const string W1000 = 'https://b.robnugen.com/art/mazes/2026/2026_nov_30_new_one_1000.jpeg';

    private const string NOT_WHOLE = 'The images did not arrive whole. Remove them and upload again.';
    private const string NOT_FILED = 'Image 1 is not one badmin filed. Remove it and upload again.';

    /**
     * A post the form accepts, with one image.
     *
     * @param array<string, mixed> $changes
     * @return array<string, mixed>
     */
    private static function post(array $changes = []): array
    {
        return $changes + [
            'title' => 'New one',
            'slug' => 'new-one',
            'date' => '2026-11-30',
            'image_name' => 'new_one',
            'description' => "First.\r\n\r\nSecond.",
            'image_full' => [self::FULL],
            'image_w1000' => [self::W1000],
            'image_width' => ['1000'],
            'image_height' => ['750'],
            'image_caption' => ['Find the way out'],
        ];
    }

    /**
     * @param array<string, mixed> $changes
     * @return list<string>
     */
    private static function problems(array $changes): array
    {
        return NewMazeForm::fromPost(self::post($changes))->problems;
    }

    public function testAGoodPostHasNoProblems(): void
    {
        $form = NewMazeForm::fromPost(self::post());

        $this->assertSame([], $form->problems);
        $this->assertSame(2026, $form->year());
        $this->assertSame('2026-11-30 00:00:00', $form->createdAt());
        $image = new MazeImage(self::FULL, self::W1000, 1000, 750, 'Find the way out');
        $this->assertEquals([$image], $form->images);
        $this->assertSame(BodyHtml::build('New one', "First.\r\n\r\nSecond.", [$image]), $form->bodyHtml());
        $this->assertStringStartsWith("<p>First.</p>\n<p>Second.</p>\n<figure", $form->bodyHtml());
    }

    public function testWhatWasTypedIsKeptForTheFormToShowAgain(): void
    {
        $form = NewMazeForm::fromPost(self::post([
            'title' => '  New one ',
            'slug' => ' Bad Slug ',
            'date' => ' tomorrow ',
            'image_name' => ' My Maze! ',
            'description' => " Kept as typed \r\n",
        ]));

        $this->assertSame('New one', $form->title);
        $this->assertSame('Bad Slug', $form->slug);
        $this->assertSame('tomorrow', $form->date);
        $this->assertSame('My Maze!', $form->image_name);
        $this->assertSame(" Kept as typed \r\n", $form->description);
        $this->assertCount(1, $form->images);
    }

    public function testBlankFormHasTheDateAndNothingElse(): void
    {
        $form = NewMazeForm::blank('2026-11-30');

        $this->assertSame(
            ['', '', '2026-11-30', '', '', [], []],
            [$form->title, $form->slug, $form->date, $form->image_name, $form->description, $form->images,
                $form->problems],
        );
    }

    public function testTitleIsRequired(): void
    {
        $this->assertSame(['Give the maze a title.'], self::problems(['title' => '   ']));
    }

    public function testTitleCanBe255CharactersOfAnyScript(): void
    {
        $this->assertSame([], self::problems(['title' => str_repeat('迷', 255)]));
        $this->assertSame(
            ['The title can be at most 255 characters.'],
            self::problems(['title' => str_repeat('迷', 256)]),
        );
    }

    public function testSlugMustBeAbleToBeAnAddress(): void
    {
        $problem = ['The slug must be lower-case letters, digits and hyphens.'];

        $this->assertSame($problem, self::problems(['slug' => 'Bad Slug']));
        $this->assertSame($problem, self::problems(['slug' => '']));
        $this->assertSame($problem, self::problems(['slug' => '../evil']));
        $this->assertSame([], self::problems(['slug' => '七夕-2015']));
    }

    public function testSlugMustFitInAFolderName(): void
    {
        // A folder name holds 255 bytes. 190 characters are allowed, and a
        // Japanese character is three bytes.
        $this->assertSame([], self::problems(['slug' => str_repeat('迷', 85)]));
        $this->assertSame(
            ['The slug is too long to be a folder name. Shorten it.'],
            self::problems(['slug' => str_repeat('迷', 86)]),
        );
        $this->assertSame([], self::problems(['slug' => str_repeat('a', 190)]));
    }

    public function testDateMustBeARealDay(): void
    {
        $problem = ['The date must be a real date, as YYYY-MM-DD.'];

        foreach (['2026-02-30', '30/11/2026', '', '2026-11-30 10:00', '2026-1-5'] as $date) {
            $this->assertSame($problem, self::problems(['date' => $date]), $date);
        }
        $this->assertSame([], self::problems(['date' => '2024-02-29']));
    }

    public function testYearMustBeOneTheSiteCanAddress(): void
    {
        $problem = ['The year must be from 1900 to 2099.'];

        $this->assertSame($problem, self::problems(['date' => '1850-01-01']));
        $this->assertSame($problem, self::problems(['date' => '2100-01-01']));
        $this->assertSame([], self::problems(['date' => '1900-01-01']));
        $this->assertSame(2099, NewMazeForm::fromPost(self::post(['date' => '2099-12-31']))->year());
    }

    public function testImageNameIsOnlyWhatBadminKeeps(): void
    {
        $problem = ['The image name can hold only a-z, 0-9, _ and -.'];

        $this->assertSame($problem, self::problems(['image_name' => 'My Maze!']));
        $this->assertSame([], self::problems(['image_name' => '']));
        $this->assertSame([], self::problems(['image_name' => 'a-z_09']));
    }

    public function testAMazeNeedsWordsOrAnImage(): void
    {
        $no_images = [
            'image_full' => [],
            'image_w1000' => [],
            'image_width' => [],
            'image_height' => [],
            'image_caption' => [],
        ];

        $this->assertSame(
            ['Give the maze a description or an image.'],
            self::problems(['description' => " \r\n "] + $no_images),
        );
        $this->assertSame([], self::problems(['description' => 'Words.'] + $no_images));
        $this->assertSame([], self::problems(['description' => '']));
    }

    public function testNoImageFieldsAtAllMeansNoImages(): void
    {
        $form = NewMazeForm::fromPost(['title' => 'T', 'slug' => 't', 'date' => '2026-11-30', 'description' => 'W']);

        $this->assertSame([], $form->problems);
        $this->assertSame([], $form->images);
        $this->assertSame("<p>W</p>\n", $form->bodyHtml());
    }

    public function testImageListsMustArriveWhole(): void
    {
        $broken = [
            'a list is shorter' => ['image_caption' => []],
            'a list is longer' => ['image_width' => ['1000', '1000']],
            'a list is a string' => ['image_full' => self::FULL],
            'a list is missing' => ['image_height' => null],
            'a list has keys' => ['image_w1000' => ['x' => self::W1000]],
            'an entry is a list' => ['image_caption' => [['nested']]],
        ];
        foreach ($broken as $what => $change) {
            $form = NewMazeForm::fromPost(self::post($change));
            $this->assertSame([self::NOT_WHOLE], $form->problems, $what);
            $this->assertSame([], $form->images, $what);
        }
    }

    public function testAnImageMustBeOneBadminFiled(): void
    {
        $bad = [
            ['image_full' => ['https://evil.example/x.png']],
            ['image_full' => [self::FULL . '"onerror="x']],
            ['image_full' => ['http://b.robnugen.com/art/mazes/2026/a.png']],
            ['image_full' => ['https://b.robnugen.com/art/mazes/2026/../../a.png']],
            ['image_full' => [self::FULL . "\n"]],
            ['image_w1000' => ['https://b.robnugen.com/art/other/2026/a.png']],
            ['image_w1000' => ['']],
            ['image_width' => ['0']],
            ['image_width' => ['20001']],
            ['image_width' => ['12.5']],
            ['image_width' => ['abc']],
            ['image_width' => ['']],
            ['image_width' => ['99999999999999999999']],
            ['image_height' => ['0']],
            ['image_height' => ['20001']],
            ['image_height' => ['-5']],
        ];
        foreach ($bad as $change) {
            $form = NewMazeForm::fromPost(self::post($change));
            $this->assertSame([self::NOT_FILED], $form->problems, json_encode($change, JSON_THROW_ON_ERROR));
            $this->assertSame([], $form->images);
        }
    }

    public function testImageSizeLimitsAreInclusive(): void
    {
        $form = NewMazeForm::fromPost(self::post(['image_width' => ['1'], 'image_height' => ['20000']]));

        $this->assertSame([], $form->problems);
        $this->assertSame([1, 20000], [$form->images[0]->width, $form->images[0]->height]);
    }

    public function testAGoodImageBesideABadOneIsKeptAndTheBadOneNamedByItsPlace(): void
    {
        $form = NewMazeForm::fromPost(self::post([
            'image_full' => [self::FULL, 'https://evil.example/x.png'],
            'image_w1000' => [self::W1000, self::W1000],
            'image_width' => ['1000', '1000'],
            'image_height' => ['750', '750'],
            'image_caption' => ['one', 'two'],
        ]));

        $this->assertSame(['Image 2 is not one badmin filed. Remove it and upload again.'], $form->problems);
        $this->assertSame(['one'], array_column($form->images, 'caption'));
    }

    public function testImagesAfterABadOneAreStillChecked(): void
    {
        $form = NewMazeForm::fromPost(self::post([
            'image_full' => ['https://evil.example/x.png', self::FULL, self::FULL],
            'image_w1000' => [self::W1000, self::W1000, self::W1000],
            'image_width' => ['1000', '1000', '0'],
            'image_height' => ['750', '750', '750'],
            'image_caption' => ['one', 'two', 'three'],
        ]));

        $this->assertSame([
            'Image 1 is not one badmin filed. Remove it and upload again.',
            'Image 3 is not one badmin filed. Remove it and upload again.',
        ], $form->problems);
        $this->assertSame(['two'], array_column($form->images, 'caption'));
    }

    public function testAFieldPostedAsAListReadsAsEmpty(): void
    {
        $this->assertSame(['Give the maze a title.'], self::problems(['title' => ['x']]));
    }

    public function testTextThatIsNotUtf8ReadsAsEmpty(): void
    {
        $this->assertSame(['Give the maze a title.'], self::problems(['title' => "bad \xC3\x28"]));
    }

    public function testAPostThatIsNotAFormListsEveryRequiredField(): void
    {
        $this->assertSame([
            'Give the maze a title.',
            'The slug must be lower-case letters, digits and hyphens.',
            'The date must be a real date, as YYYY-MM-DD.',
            'Give the maze a description or an image.',
        ], NewMazeForm::fromPost('nope')->problems);
    }

    public function testEveryProblemIsListedAtOnce(): void
    {
        $this->assertSame(
            ['Give the maze a title.', 'The date must be a real date, as YYYY-MM-DD.'],
            self::problems(['title' => '', 'date' => 'soon']),
        );
    }

    public function testWithProblemAddsOneAndKeepsWhatWasTyped(): void
    {
        $form = NewMazeForm::fromPost(self::post())->withProblem('A maze is already at /2026/new-one/.');

        $this->assertSame(['A maze is already at /2026/new-one/.'], $form->problems);
        $this->assertSame('New one', $form->title);
        $this->assertCount(1, $form->images);
    }

    public function testWithProblemKeepsTheProblemsAlreadyThere(): void
    {
        $form = NewMazeForm::fromPost(self::post(['title' => '']))->withProblem('Another.');

        $this->assertSame(['Give the maze a title.', 'Another.'], $form->problems);
    }

    public function testAFormWithProblemsCannotBeSaved(): void
    {
        $form = NewMazeForm::fromPost(self::post(['title' => '']));

        foreach ([$form->year(...), $form->createdAt(...), $form->bodyHtml(...)] as $read) {
            try {
                $read();
                $this->fail('A form with problems gave a value to save.');
            } catch (\LogicException) {
            }
        }
    }
}
