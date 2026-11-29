#!/usr/bin/env bash
# Runs after Claude Code edits or writes a file.
# Checks PHP files with PHPCS and runs the unit tests for changes in src/ or tests/.
# Exit code 2 sends the output back to Claude so it can fix the problem.

# Claude Code passes details about the tool call as JSON on stdin.
input="$(cat)"

# Read tool_input.file_path from the JSON. PHP is used instead of jq,
# so no extra tool has to be installed.
file="$(printf '%s' "$input" | php -r '
	$data = json_decode( stream_get_contents( STDIN ), true );
	echo $data["tool_input"]["file_path"] ?? "";
')"

# Only PHP files are checked.
case "$file" in
	*.php) ;;
	*) exit 0 ;;
esac

cd "$CLAUDE_PROJECT_DIR" || exit 0

# Coding standards for exactly this file.
if ! lint_output="$(vendor/bin/phpcs -q --no-colors "$file" 2>&1)"; then
	echo "PHPCS found problems in $file:" >&2
	echo "$lint_output" >&2
	exit 2
fi

# Unit tests, but only for changes to plugin code or tests.
case "$file" in
	"$CLAUDE_PROJECT_DIR"/src/* | "$CLAUDE_PROJECT_DIR"/tests/*)
		if ! test_output="$(vendor/bin/phpunit --no-progress --colors=never 2>&1)"; then
			echo "Unit tests failed after editing $file:" >&2
			echo "$test_output" >&2
			exit 2
		fi
		;;
esac

exit 0