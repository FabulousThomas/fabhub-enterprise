<?php
class Common
{
    protected $db;

    public function __construct()
    {
        $this->db = new MySQL;
    }

    // INSERT
    public function insert($query, $params = [])
    {
        $this->db->query($query);
        foreach ($params as $key => $value) {
            $this->db->bind($key, $value);
        }
        return $this->db->execute();
    }

    // SELECT SINGLE
    public function selectSingle($query, $params = [])
    {
        $this->db->query($query);
        foreach ($params as $key => $value) {
            $this->db->bind($key, $value);
        }
        return $this->db->singleSet();
    }

    // SELECT ALL
    public function selects($query, $params = [])
    {
        $this->db->query($query);
        foreach ($params as $key => $value) {
            $this->db->bind($key, $value);
        }
        return $this->db->resultSet();
    }

    public function select($query)
    {
        $this->db->query($query);
        return $this->db->resultSet();
    }

    // UPDATE
    public function update($query, $params = [])
    {
        $this->db->query($query);
        foreach ($params as $key => $value) {
            $this->db->bind($key, $value);
        }
        return $this->db->execute();
    }

    // GET SETTINGS AS [key => value], filling in defaults for missing keys
    public function getSettings(array $defaults = [])
    {
        $settings = $defaults;
        foreach ($this->select("SELECT `key`, `value` FROM `settings`") as $row) {
            $settings[$row->key] = $row->value;
        }
        return $settings;
    }

    // INSERT OR UPDATE A SINGLE SETTING
    public function saveSetting($key, $value, $group = 'general')
    {
        $exists = $this->selectSingle("SELECT `id` FROM `settings` WHERE `key` = :key LIMIT 1", [':key' => $key]);

        if ($exists) {
            return $this->update(
                "UPDATE `settings` SET `value` = :value, `updated_at` = NOW() WHERE `key` = :key",
                [':value' => $value, ':key' => $key]
            );
        }

        return $this->insert(
            "INSERT INTO `settings` (`key`, `value`, `group`) VALUES (:key, :value, :group)",
            [':key' => $key, ':value' => $value, ':group' => $group]
        );
    }

    // ID of the row inserted last on this connection
    public function lastInsertId()
    {
        return (int) $this->db->lastInsertId();
    }

    // DELETE
    public function delete($query, $params = [])
    {
        $this->db->query($query);
        foreach ($params as $key => $value) {
            $this->db->bind($key, $value);
        }
        return $this->db->execute();
    }
}
