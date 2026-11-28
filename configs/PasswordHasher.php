<?php

    class PasswordHasher {

        public static function hashPassword($password): ?string {
            if (!$password) {
                return null;
            }

            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            return $hashedPassword;
        }

        public static function verifyPassword($password, $hashedPassword): ?bool {

            if (password_verify($password, $hashedPassword)) {
                return true;
            } else {
                return false;
            }
        }
    }

?>