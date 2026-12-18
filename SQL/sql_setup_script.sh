#!/bin/sh

set -e
cd "$(dirname "$0")"

mariadb --version
echo
echo "Creating user..."
sudo mariadb < create_user.sql
echo
echo "Checking user permissions (provide database user password)..."
mariadb -u assistant_user -p assistant_pme < show_privileges.sql
echo
echo "Creating student B tables..."
sudo mariadb < create_tables_student_b.sql
echo
echo "Setup finished."
