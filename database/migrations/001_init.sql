-- VisioVOD — schéma de base (SQLite uniquement : syntaxe propre à SQLite)

CREATE TABLE IF NOT EXISTS users (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    email         TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    created_at    TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS videos (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id        INTEGER NOT NULL REFERENCES users(id),
    public_id      TEXT NOT NULL UNIQUE,
    title          TEXT NOT NULL,
    original_name  TEXT NOT NULL,
    staging_path   TEXT,
    status         TEXT NOT NULL DEFAULT 'uploaded',
    -- uploaded -> queued -> encoding -> ready | error
    encode_mode    TEXT,
    duration_sec   REAL,
    width          INTEGER,
    height         INTEGER,
    poster_path    TEXT,
    size_bytes     INTEGER NOT NULL DEFAULT 0,
    error_message  TEXT,
    created_at     TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at     TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS renditions (
    id        INTEGER PRIMARY KEY AUTOINCREMENT,
    video_id  INTEGER NOT NULL REFERENCES videos(id),
    name      TEXT NOT NULL,             -- 1080p, 720p, 480p, 360p, original
    width     INTEGER NOT NULL,
    height    INTEGER NOT NULL,
    bandwidth INTEGER NOT NULL,          -- bits/s, pour le master playlist
    phase     INTEGER NOT NULL DEFAULT 1,
    UNIQUE (video_id, name)
);

CREATE TABLE IF NOT EXISTS segments (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    rendition_id INTEGER NOT NULL REFERENCES renditions(id),
    idx          INTEGER NOT NULL,
    filename     TEXT NOT NULL,          -- init.mp4 ou seg-00001.m4s
    duration     REAL NOT NULL DEFAULT 0,-- 0 pour init.mp4
    is_init      INTEGER NOT NULL DEFAULT 0,
    storage_path TEXT NOT NULL,          -- chemin chez le pilote de stockage
    size_bytes   INTEGER NOT NULL DEFAULT 0,
    UNIQUE (rendition_id, idx)
);

CREATE TABLE IF NOT EXISTS jobs (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    video_id   INTEGER NOT NULL REFERENCES videos(id),
    type       TEXT NOT NULL DEFAULT 'encode',
    status     TEXT NOT NULL DEFAULT 'pending',  -- pending|running|done|error
    attempts   INTEGER NOT NULL DEFAULT 0,
    message    TEXT,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);
