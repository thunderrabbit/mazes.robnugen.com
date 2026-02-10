<?php
// classes/Mazes.php

class Mazes {
    protected $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function getMazes($limit = 10, $offset = 0) {
        $sql = "SELECT * FROM mazes ORDER BY published_at DESC LIMIT :limit OFFSET :offset";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getMazeByYearAndSlug($year, $slug) {
        $sql = "SELECT * FROM mazes WHERE maze_year = :year AND slug = :slug LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':year', (int)$year, PDO::PARAM_INT);
        $stmt->bindValue(':slug', $slug, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getTotalCount() {
        $sql = "SELECT COUNT(*) FROM mazes";
        $stmt = $this->db->query($sql);
        return $stmt->fetchColumn();
    }
}
