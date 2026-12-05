-- M3: events can be cancelled (shown to students, closed for registration).
ALTER TABLE event
    MODIFY status ENUM('Draft','Publish','Selesai','Dibatalkan') DEFAULT 'Draft';
