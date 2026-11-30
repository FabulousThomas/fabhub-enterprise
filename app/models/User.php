<?php
/*
 * User model
 * Creates Database instance
 * Handles users details
 * Register users
 * Inserts into users table
 */
class User
{
   private $db;

   public function __construct()
   {
      $this->db = new MySQL; // Assuming MySQL is the database class used
   }

   // Users register (USE CASE)
   public function register($data)
   {
      $this->db->query('INSERT INTO users (name, username, email, password) VALUES (:name, :username, :email, :password)');
      // Bind values
      $this->db->bind(':name', $data['name']);
      $this->db->bind(':username', $data['username']);
      $this->db->bind(':email', $data['email']);
      $this->db->bind(':password', $data['password']);

      // Execute query
      if ($this->db->execute()) {
         return true;
      } else {
         return false;
      }
   }

   // Users login (USE CASE)
   // Returns the user row on success, false otherwise.
   public function login($email, $password)
   {
      $this->db->query('SELECT * FROM users WHERE email = :email LIMIT 1');
      $this->db->bind(':email', $email);
      $row = $this->db->singleSet();

      if (!$row) {
         return false;
      }

      $stored = $row->password;

      if (password_get_info($stored)['algoName'] !== 'unknown') {
         // Normal case: stored value is a hash
         if (!password_verify($password, $stored)) {
            return false;
         }
         if (password_needs_rehash($stored, PASSWORD_DEFAULT)) {
            $this->updatePassword($row->id, $password);
         }
         return $row;
      }

      // Legacy account saved before hashing was enabled: compare once, then upgrade to a hash
      if (hash_equals((string) $stored, (string) $password)) {
         $this->updatePassword($row->id, $password);
         return $row;
      }

      return false;
   }

   // Store a new password as a hash
   public function updatePassword($id, $password)
   {
      $this->db->query('UPDATE users SET password = :password WHERE id = :id');
      $this->db->bind(':password', password_hash($password, PASSWORD_DEFAULT));
      $this->db->bind(':id', (int) $id);
      return $this->db->execute();
   }

   // Check for email
   public function checkEmail($email)
   {
      $this->db->query('SELECT * FROM users WHERE email = :email');
      $this->db->bind(':email', $email);
      $this->db->singleSet();

      if ($this->db->rowCount() > 0) {
         return true;
      } else {
         return false;
      }
   }

   // Check for username
   public function checkUsername($username)
   {
      $this->db->query('SELECT * FROM users WHERE username = :username');
      $this->db->bind(':username', $username);
      $this->db->singleSet();

      if ($this->db->rowCount() > 0) {
         return true;
      } else {
         return false;
      }
   }

   // End every signed-in session of this account (they're checked against this number on each admin request)
   public function bumpSessionVersion($id): int
   {
      $this->db->query('UPDATE users SET session_version = session_version + 1 WHERE id = :id');
      $this->db->bind(':id', (int) $id);
      $this->db->execute();
      $this->db->query('SELECT session_version FROM users WHERE id = :id');
      $this->db->bind(':id', (int) $id);
      return (int) ($this->db->singleSet()->session_version ?? 0);
   }

   public function getUserById($id)
   {
      $this->db->query('SELECT * FROM users WHERE id = :id');
      $this->db->bind(':id', $id);

      $row = $this->db->singleSet();

      return $row;
   }
}
