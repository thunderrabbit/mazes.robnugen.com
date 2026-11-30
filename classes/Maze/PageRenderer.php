<?php

declare(strict_types=1);

namespace Maze;

/**
 * Turns one maze into its whole HTML page, through the framework's
 * templates: templates/maze/page.tpl.php inside templates/layout/maze.tpl.php.
 *
 * The page is written to a static file and served to everyone, so the
 * templates show nothing about who is looking.
 */
final class PageRenderer
{
    public function __construct(
        private readonly \Config\Settings $config,
        private readonly \Security\CSRFProtectaroo $csrf,
    ) {
    }

    /**
     * @param Maze $prev the maze before it in feature order
     * @param Maze $next the maze after it
     */
    public function render(Maze $maze, Maze $prev, Maze $next): string
    {
        // The post's date as WordPress saved it. It is shown as that day, not converted.
        $created = new \DateTimeImmutable($maze->created_at, new \DateTimeZone('UTC'));

        $page = $this->template('maze/page.tpl.php');
        $page->set('maze', $maze);
        $page->set('prev', $prev);
        $page->set('next', $next);
        $page->set('created_day', $created->format('Y-m-d'));
        $page->set('created_text', $created->format('j F Y'));

        $layout = $this->template('layout/maze.tpl.php');
        $layout->set('page_title', $maze->title . ' | ' . $this->config->site_title);
        $layout->set('site_title', $this->config->site_title);
        $layout->set('page_content', $page->grabTheGoods());

        return $layout->grabTheGoods();
    }

    private function template(string $file): \View\Template
    {
        // @infection-ignore-all Template insists on a count of what waits for an
        // admin. These two templates never show one, so no test can tell 0 from 1.
        $template = new \View\Template(config: $this->config, csrf: $this->csrf, admin_count: 0);
        $template->setTemplate($file);
        return $template;
    }
}
