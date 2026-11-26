<?php
// Rules that stop easy passwords. Used at registration, account creation, password change and reset.

const WEAK_FRAGMENTS = [
    'password', 'passw0rd', 'qwerty', 'asdfgh', '123456', '654321', 'abcdef', 'letmein', 'welcome',
    'iloveyou', 'admin123', 'staff123', 'football', 'katara', 'nairobi', 'kenya', 'ncwsc',
];

// Returns a list of problems (an empty list means the password is acceptable).
// $personal = the person's name, username and email, which must not appear in the password.
function password_problems(string $password, array $personal = []): array
{
    $problems = [];

    if (strlen($password) < 10) {
        $problems[] = 'Use at least 10 characters.';
    }
    if (!preg_match('/[a-z]/', $password)) {
        $problems[] = 'Add a lowercase letter.';
    }
    if (!preg_match('/[A-Z]/', $password)) {
        $problems[] = 'Add an uppercase letter.';
    }
    if (!preg_match('/[0-9]/', $password)) {
        $problems[] = 'Add a number.';
    }
    if (!preg_match('/[^A-Za-z0-9]/', $password)) {
        $problems[] = 'Add a symbol such as # or !.';
    }
                                                                              
    $lower = strtolower($password);
    foreach (WEAK_FRAGMENTS as $fragment) {
        if (strpos($lower, $fragment) !== false) {
            $problems[] = 'Do not use common words or patterns such as ' . $fragment . '.';
            break;
        }
    }
    if (preg_match('/(.)\1{3,}/', $password)) {
        $problems[] = 'Do not repeat the same character four or more times.';
    }

    foreach ($personal as $item) {
        $parts = preg_split('/[\s@._-]+/', strtolower(trim((string) $item)));
        foreach ($parts as $part) {
            if (strlen($part) >= 4 && strpos($lower, $part) !== false) {
                $problems[] = 'Do not include your name, username or email in the password.';
                break 2;
            }
        }
    }
    return $problems;
}

// A random temporary password that always passes the rules (used when an administrator resets a password).
function generate_temp_password(): string
{
    $sets = ['abcdefghijkmnpqrstuvwxyz', 'ABCDEFGHJKLMNPQRSTUVWXYZ', '23456789', '#!@%*-'];
    $all = implode('', $sets);
    do {
        $chars = [];
        foreach ($sets as $set) {
            $chars[] = $set[random_int(0, strlen($set) - 1)];
        }
        while (count($chars) < 12) {
            $chars[] = $all[random_int(0, strlen($all) - 1)];
        }
        for ($i = count($chars) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            $tmp = $chars[$i];
            $chars[$i] = $chars[$j];
            $chars[$j] = $tmp;
        }
        $password = implode('', $chars);
    } while (password_problems($password) !== []);
    return $password;
}
