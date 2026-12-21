#!/bin/bash
# HRProtect v1.0.0. Adds HRProtect's own part to the documents the HRProprietary Engine distributes, & takes nothing from them.
# Usage: bash Documentation/Build/Adoption/adopt.sh <the Engine's own tree> <the HRProtect tree>
# The Engine's own tree is its repository, or a starter kit of it, as its maintainer distributes it. It is read & never changed.
# It writes each document HRProtect adds to from the Engine's own copy, with the Engine's own Documentation/Build/add_to_engine_documents.py,
# then the error catalogue. It gives the mode 0644 to the one document the Engine distributes as a file that may be executed.
# Then it checks the whole tree against the Engine's with check_adoption.py.
# Documentation/ENGINE_RECONCILIATION_HRPROTECT.txt says what each step does. Python is told to write no bytecode into either tree.
T=$(cd "$(dirname "$0")" && pwd)
ENGINE=${1%/}; TREE=${2%/}
if [ ! -f "$ENGINE/Resources/Kernel/kernel.php" ] || [ ! -f "$TREE/protectCore.php" ]; then
  echo "Usage: bash adopt.sh <the Engine's own tree> <the HRProtect tree>" >&2
  exit 64
fi
python3 -I -B "$TREE/Documentation/Build/add_to_engine_documents.py" "$ENGINE" "$TREE" "$T/engine_document_additions.txt" || exit 1
python3 -I -B "$T/adopt_error_descriptions.py" "$ENGINE/Documentation/ERROR_DESCRIPTIONS.txt" "$TREE" "$T/errors_header_lines.txt" "$T/errors_guards.txt" "$T/errors_block.txt" "$TREE/Documentation/ERROR_DESCRIPTIONS.txt" || exit 1
# Documentation/CODING_CONVENTIONS.txt is 0755 in the Engine's repository, & is a document. Whoever copies the Engine's documents copies that with them.
chmod 0644 "$TREE/Documentation/CODING_CONVENTIONS.txt" || exit 1
python3 -I -B "$T/check_adoption.py" "$ENGINE" "$TREE"
