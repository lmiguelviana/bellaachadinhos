<?php
// Simple test endpoint
header('Content-Type: application/json');
echo json_encode(['ok' => true, 'message' => 'API works!']);