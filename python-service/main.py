from collections import defaultdict
import json
from fastapi import FastAPI, WebSocket, WebSocketDisconnect

app = FastAPI(title="PaperSync realtime")
rooms: dict[str, set[WebSocket]] = defaultdict(set)

@app.get("/health")
async def health():
    return {"status": "ok"}

@app.websocket("/ws/{document_id}")
async def document_room(ws: WebSocket, document_id: str):
    # Add signed room tokens + membership checks before public deployment.
    await ws.accept()
    room = str(document_id)
    rooms[room].add(ws)
    try:
        await ws.send_text(json.dumps({"type": "presence", "message": "connected"}))
        while True:
            try:
                msg = json.loads(await ws.receive_text())
            except json.JSONDecodeError:
                continue
            if msg.get("type") != "update":
                continue
            payload = json.dumps({
                "type": "update",
                "title": str(msg.get("title", "Untitled document"))[:200],
                "content": str(msg.get("content", ""))[:2_000_000],
            })
            for peer in list(rooms[room]):
                if peer is ws:
                    continue
                try:
                    await peer.send_text(payload)
                except Exception:
                    rooms[room].discard(peer)
    except WebSocketDisconnect:
        pass
    finally:
        rooms[room].discard(ws)
        if not rooms[room]:
            rooms.pop(room, None)
