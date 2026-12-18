#!/bin/sh

set -e
cd "$(dirname "$0")"

mariadb --version
sudo mariadb < create_user.sql
mariadb -u assistant_user -p assistant_pme < show_privileges.sql
sudo mariadb < create_tables_student_b.sql

echo "Setup finished."
