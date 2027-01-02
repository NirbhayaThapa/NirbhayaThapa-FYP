from collections import defaultdict
import hashlib
import hmac
import json
import time
from pathlib import Path

from fastapi import FastAPI, WebSocket, WebSocketDisconnect

app = FastAPI(title="PaperSync realtime")
rooms: dict[str, set[WebSocket]] = defaultdict(set)

SECRET = (Path(__file__).resolve().parent.parent / "config" / "ws_secret.txt").read_text().strip().encode()
if len(SECRET) < 32:
    raise RuntimeError("WebSocket secret missing")


def valid_token(token: str, document_id: str):
    """Return the user's role if the token is valid, otherwise None."""
    try:
        doc, role, expires, signature = token.split(".")
        expected = hmac.new(SECRET, f"{doc}.{role}.{expires}".encode(), hashlib.sha256).hexdigest()
        if (hmac.compare_digest(expected.encode(), signature.encode())
                and doc == document_id and int(expires) > time.time()):
            return role
    except ValueError:
        pass
    return None


@app.get("/health")
async def health():
    return {"status": "ok"}


@app.websocket("/ws/{document_id}")
async def document_room(ws: WebSocket, document_id: str):
    role = valid_token(ws.query_params.get("token", ""), document_id)
    if role is None:
        await ws.close(code=1008)
        return

    await ws.accept()
    rooms[document_id].add(ws)
    try:
        await ws.send_text(json.dumps({"type": "presence", "message": "connected"}))
        while True:
            try:
                msg = json.loads(await ws.receive_text())
            except json.JSONDecodeError:
                continue
            if not isinstance(msg, dict) or msg.get("type") != "update" or role == "viewer":
                continue
            payload = json.dumps({
                "type": "update",
                "title": str(msg.get("title", "Untitled document"))[:200],
                "content": str(msg.get("content", ""))[:2_000_000],
            })
            for peer in list(rooms.get(document_id, ())):
                if peer is ws:
                    continue
                try:
                    await peer.send_text(payload)
                except Exception:
                    rooms[document_id].discard(peer)
    except WebSocketDisconnect:
        pass
    finally:
        rooms[document_id].discard(ws)
        if not rooms[document_id]:
            rooms.pop(document_id, None)