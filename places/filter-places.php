<?php
// Redirect to unified search page with filters preserved
$query_string = http_build_query($_GET);
$redirect_url = 'search-places.php' . ($query_string ? '?' . $query_string : '');
header('Location: ' . $redirect_url);
exit;
?>
