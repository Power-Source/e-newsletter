# PS-eNewsletter – Handbuch

Dieses Handbuch richtet sich an Administratoren, Newsletter-Redaktionen und Abonnenten. Es beschreibt den Stand der Version 1.1.4. Je nach Berechtigung, Konfiguration und installierten Erweiterungen können Menüs und Auswahlmöglichkeiten abweichen.

Die Screenshots stammen aus einer lokalen Testumgebung. Beispieladressen und Gruppennamen wurden für die Darstellung ersetzt; sie zeigen keine echten Zugangsdaten oder Abonnentendaten.

## Inhalt

1. [Administration und Einrichtung](#administration-und-einrichtung)
2. [Gruppen und Abonnenten](#gruppen-und-abonnenten)
3. [Newsletter erstellen und bearbeiten](#newsletter-erstellen-und-bearbeiten)
4. [Versand und Kontrolle](#versand-und-kontrolle)
5. [Kampagnen und Automationen](#kampagnen-und-automationen)
6. [Abonnements für Benutzer](#abonnements-für-benutzer)
7. [Fehler und häufige Fragen](#fehler-und-häufige-fragen)

## Administration und Einrichtung

### Installation und erste Schritte

1. Den Plugin-Ordner `e-newsletter` nach `wp-content/plugins/` kopieren und PS-eNewsletter im ClassicPress-Backend aktivieren.
2. **PS-eNewsletter → Berichte** öffnen und **Erste Schritte mit PS-eNewsletter** aufklappen. Die Links führen zu den wichtigsten Einstellungen und Arbeitsschritten.
3. Versand und Absender einrichten, Gruppen anlegen und die Anmeldung prüfen.
4. Einen Newsletter erstellen, eine Test-Mail an ein eigenes Postfach senden und erst nach Kontrolle an die gewünschte Zielgruppe versenden.

![Aufgeklappte Einstiegshilfe im Dashboard](screenshots/erste-schritte.png)

### Einstellungen

Unter **PS-eNewsletter → Einstellungen** sind die Bereiche über Register erreichbar:

![Register der Newsletter-Einstellungen](screenshots/einstellungen.png)

| Bereich | Zweck |
| --- | --- |
| Allgemeine Einstellungen | Absendername, Vorschauadresse, Kontaktinformationen, Anmeldung und Double Opt-in konfigurieren. |
| Ausgehende E-Mail-Einstellungen | Absenderadresse, SMTP oder PHP-Mail, Verbindung und Versandlimit festlegen. |
| Bounce-Einstellungen | Optional ein Postfach für unzustellbare Nachrichten einrichten. Dafür wird die PHP-Erweiterung IMAP benötigt. |
| Benutzerberechtigungen | Festlegen, welche Rollen Newsletter-Funktionen verwenden dürfen. |
| Shortcodes | Verfügbare Platzhalter und Shortcodes nachschlagen. |
| Uninstall | Einstellungen zur Deinstallation; die Auswirkungen vor einer Änderung sorgfältig prüfen. |

Für SMTP Host, Port, Verschlüsselung und Zugangsdaten des Mail-Anbieters verwenden und eine zum Anbieter passende Absenderadresse eintragen. Einstellungen speichern und den angebotenen Verbindungstest ausführen; dieser sendet eine Test-E-Mail an die konfigurierte Absenderadresse. Das Versandlimit muss zu den Vorgaben des Anbieters passen.

**Double Opt-in:** Ist die Option aktiviert, erhalten nicht registrierte Benutzer eine Bestätigungs-E-Mail. Anmeldung und Bestätigungslink mit einem eigenen Testpostfach prüfen. Die Verantwortung für Einwilligungen, Datenschutzhinweise und Aufbewahrung liegt beim Website-Betreiber.

Für geplante und im Hintergrund wartende Sendungen muss WP-Cron regelmäßig ausgeführt werden. Auf wenig besuchten Websites kann ein Server-Cron den ClassicPress-Cron regelmäßig anstoßen. Zeitzone und Versandzeitpunkt im Backend kontrollieren.

## Gruppen und Abonnenten

### Gruppen anlegen

1. **PS-eNewsletter → Gruppen** öffnen und einen Gruppennamen eingeben.
2. Bei Bedarf markieren, dass öffentliche Benutzer der Gruppe beitreten können.
3. **Gruppe hinzufügen** wählen. Bestehende Gruppen lassen sich in der Übersicht verwalten.

### Abonnenten hinzufügen oder importieren

1. **PS-eNewsletter → Abonnenten** öffnen und **Zeige die Formulare für neuen Abonnenten / Import** anklicken.
2. Für einen einzelnen Eintrag E-Mail-Adresse, gegebenenfalls Namen und Gruppen eingeben und **Abonnenten hinzufügen** wählen.
3. Für einen Import eine CSV-Datei wählen, das passende Trennzeichen einstellen und die Gruppen auswählen. Erwartet werden die Spalten E-Mail, Vorname und Nachname, ohne Überschriften; nur die E-Mail-Adresse ist erforderlich. Die verlinkte Beispieldatei hilft beim Aufbau.
4. Nach dem Import Anzahl, Gruppenzuordnung und Abonnementstatus kontrollieren. Für den Export das entsprechende Formular auf derselben Seite öffnen.

Nur Kontakte importieren, deren Verwendung und Einwilligung geklärt sind. Änderungen an Abonnenten werden laut Oberfläche nicht zurück an ClassicPress-Benutzer synchronisiert.

### Anmeldeformular auf der Website

Eine Seite erstellen oder bearbeiten und den Shortcode `[enewsletter_subscribe]` einfügen. Die veröffentlichte Seite anschließend im ausgeloggten Zustand prüfen. Ob Name und Gruppen angezeigt werden und welche Gruppen verfügbar sind, hängt von Shortcode- und Plugin-Einstellungen ab. Je nach Konfiguration muss die Anmeldung per E-Mail bestätigt werden.

## Newsletter erstellen und bearbeiten

1. **PS-eNewsletter → Newsletters → Erstelle Newsletter** wählen. Einen vorhandenen Newsletter öffnest du über **Bearbeiten**.
2. Links unter **Bausteine** einen passenden Baustein anklicken oder in die geöffnete Struktur ziehen. Über die Suche lassen sich Bausteine schneller finden.
3. Einen Baustein in der Vorschau oder unter **Struktur und Spalten bearbeiten** auswählen. Seine Einstellungen erscheinen im Bereich **Einstellungen**. Leere Bausteine sind über die Struktur erreichbar.
4. Betreff und Inhalt bearbeiten. Über **Desktop** und **Mobil** die Vorschau wechseln. **Rückgängig** und **Wiederholen** helfen bei Änderungen.
5. **Newsletter speichern** wählen, um den Newsletter dauerhaft zu aktualisieren.

![Newsletter-Builder mit Bausteinen, Vorschau und Einstellungen](screenshots/builder.png)

Auf schmalen Bildschirmen können die Bereiche untereinander statt nebeneinander erscheinen.

### Texte, Bilder und Vorlagen

- Einfache Überschriften, Textabsätze und Schaltflächenbeschriftungen lassen sich in der Vorschau per Doppelklick oder Eingabetaste direkt bearbeiten. Bei einzeiligen Feldern übernimmt die Eingabetaste; beim Verlassen des Feldes wird die Änderung ebenfalls übernommen. **Escape** verwirft die laufende direkte Bearbeitung.
- Formatierte Inhalte, HTML, Platzhalter und Shortcodes über die Baustein-Einstellungen bearbeiten. Nicht jeder Text ist für die direkte Bearbeitung geeignet.
- Bei unterstützten Bild-, Logo-, Hero- und GIF-Feldern eine Datei aus der **Mediathek** wählen oder die URL manuell eintragen. Für aussagekräftige Bilder Alternativtexte ergänzen.
- Unter **Struktur und Spalten bearbeiten** Abschnitte und Bausteine anordnen. **Mail-Rahmen & Branding** enthält allgemeine Gestaltungseinstellungen.
- **Vorlagen** aufklappen, um eine Vorlage anzuwenden oder zu verwalten. Achtung: Eine angewendete Vorlage ersetzt die aktuelle Struktur.

### Wiederherstellungsentwürfe

Änderungen werden zusätzlich als separater Wiederherstellungsentwurf für den angemeldeten Benutzer gesichert. Das ist **kein reguläres Speichern** des Newsletters.

1. Den Status oberhalb der Werkzeugleiste beachten. Bei einem Fehler **Erneut sichern** verwenden oder den Newsletter regulär speichern.
2. Nach erneutem Öffnen bei Bedarf **Entwürfe aktualisieren** wählen, einen verfügbaren Entwurf auswählen und **Wiederherstellen** oder **Verwerfen** anklicken.
3. Wiederherstellen ersetzt den aktuellen Editorinhalt, nicht unmittelbar den gespeicherten Newsletter. Erst **Newsletter speichern** übernimmt die Fassung.
4. Falls die gespeicherte Fassung zwischenzeitlich geändert wurde, erscheint vor dem Überschreiben eine Konfliktmeldung. Nur nach Prüfung ausdrücklich bestätigen.

Die automatische Sicherung ist auf 2 MiB pro Entwurf begrenzt. Ein erfolgreicher regulärer Speichervorgang entfernt zugehörige unveränderte Entwürfe; andere oder zwischenzeitlich veränderte Entwürfe bleiben bestehen. Über **Versionen** in der Newsletter-Liste können frühere gespeicherte Fassungen geprüft werden.

### Test-Mail

Im Builder eine eigene erreichbare Adresse im Feld für die Test-E-Mail angeben und **Test-Mail (Live)** wählen. Die Test-Mail verwendet den aktuellen Editorinhalt, speichert den Newsletter aber nicht. Darstellung, Links, Bilder und Abmeldung vor dem eigentlichen Versand prüfen; ein erfolgreicher Test garantiert nicht dieselbe Darstellung in jedem Mailprogramm.

## Versand und Kontrolle

1. Den Newsletter speichern und in **PS-eNewsletter → Newsletters** bei der gewünschten Ausgabe **Senden** wählen.
2. Die **Checkliste vor dem Versand** und alle Hinweise lesen. Geprüft werden unter anderem Betreff, Absender, sichtbarer Inhalt, Abmeldelink, Bild-Alternativtexte und auffällige Linkformen. Links werden nicht auf Erreichbarkeit geprüft.
3. Empfängergruppen oder Rollen, Versandoptionen und gegebenenfalls Zeitpunkt kontrollieren. Abgemeldete Benutzer werden nicht angeschrieben.
4. Nur nach Prüfung die Checkliste bestätigen. Hinweise können nach ausdrücklicher Bestätigung übergangen werden; sie sind keine Freigabe für einen ungeprüften Versand.
5. Für einen späteren Versand neben dem Zeitpunkt **Bearbeiten** wählen, Datum und Uhrzeit eingeben und mit **Setzen** übernehmen. Anschließend den Versandauftrag über **Newsletter jetzt senden** oder **Im Hintergrund senden (per CRON)** anlegen. Ohne gesetzten späteren Zeitpunkt beginnt der jeweilige Versand sofort beziehungsweise im Hintergrund.

![Checkliste vor dem Versand mit Beispiel-Absender](screenshots/versand-checkliste.png)

Der geprüfte Inhalt wird beim Start übernommen. Betreff und Absender werden dagegen erst beim tatsächlichen Versand aus dem Newsletter gelesen; diese Angaben während eines laufenden oder geplanten Versands deshalb nicht unbedacht ändern.

Beim manuellen Versand zeigen die Zähler gesendete, unzustellbare, manuell wartende und für CRON vorgemerkte Nachrichten. Bei einem Fehler hält der Versand an. Erst Versandliste und Einstellungen prüfen, da der letzte Status unklar sein kann. Eine Pause oder die Übergabe an WP-Cron ist über die angezeigten Schaltflächen möglich.

### Berichte

Unter **Berichte** und bei den Kampagnen-Metriken lassen sich Zustellung und Reaktionen nachvollziehen. Öffnungsraten und darauf beruhende Reaktivität sind nur Schätzwerte: Blockierte Bilder können Öffnungen verhindern, automatische Datenschutz- oder Proxy-Abrufe sie erhöhen. Klickdaten und personenbezogene Berichte nur entsprechend den Datenschutzvorgaben verwenden.

## Kampagnen und Automationen

1. Unter **PS-eNewsletter → Kampagnen & Automationen** auf **Neue Kampagne** oder **Neue Automation** klicken.
2. Titel, Newsletter-Vorlage und gewünschte Zielgruppen auswählen. Bleibt die Gruppenauswahl leer, richtet sich der Lauf an alle aktiven Abonnenten.
3. Für eine Kampagne ein Intervall in Stunden, Tagen oder Wochen und optional einen Startzeitpunkt als Unix-Timestamp angeben. Für eine Automation den Auslöser wählen: neuer Beitrag, neues Produkt oder geplanter Digest.
4. Zunächst als **Entwurf** speichern und Inhalt, Zielgruppe, Auslöser und Zeitpunkt prüfen. Erst danach den Status **Aktiv** setzen.
5. In der Übersicht können Kampagnen bearbeitet, pausiert, fortgesetzt, gestoppt und ihre **Metriken** geöffnet werden. Für geplante Läufe muss WP-Cron funktionieren.

Bei beitrags- oder produktgesteuerten Automationen in den entsprechenden Builder-Bausteinen gegebenenfalls die Inhaltsquelle **Aus Automation-Trigger** auswählen.

## Abonnements für Benutzer

### Anmelden und abmelden

1. Das Newsletter-Anmeldeformular auf der Website öffnen, die verlangten Angaben eintragen und gegebenenfalls gewünschte Gruppen auswählen.
2. Die Anmeldung absenden. Wenn eine Bestätigungs-E-Mail ankommt, den darin enthaltenen Link verwenden. Bei ausbleibender Nachricht auch den Spam-Ordner prüfen.
3. Über den persönlichen Abmeldelink in einem Newsletter lässt sich das Abonnement beenden. Den persönlichen Link nicht weitergeben.

### Angemeldete Benutzer

Wenn der Zugang im Backend verfügbar ist, **PS-eNewsletter → Meine Abonnements** öffnen. Dort können vorhandene Gruppen ausgewählt und über **Abonnements speichern** übernommen werden. **Von allen Newslettern abmelden** beendet das gesamte Abonnement. Je nach aktuellem Status und Berechtigung kann stattdessen **Newsletter abonnieren** erscheinen.

![Beispielansicht zur Verwaltung eigener Abonnements](screenshots/meine-abonnements.png)

## Fehler und häufige Fragen

| Problem | Prüfung |
| --- | --- |
| Test-Mail kommt nicht an | Adresse und Spam-Ordner prüfen, dann SMTP-/PHP-Mail-Einstellungen und Verbindungstest kontrollieren. |
| Geplanter Versand bleibt stehen | WP-Cron, geplante Zeit, Versandlimit und Hosting-Einstellungen prüfen. |
| Versand wurde angehalten | Angezeigte Fehlermeldung, Versandliste und Einstellungen prüfen, bevor fortgesetzt wird. |
| Änderungen fehlen nach erneutem Öffnen | Wiederherstellungsentwürfe aktualisieren und passenden Entwurf wiederherstellen. Danach regulär speichern. |
| Checkliste zeigt Hinweise | Betreff, Absender, Inhalt, Abmeldelink, Alternativtexte und Links prüfen; Hinweise können nach bewusster Bestätigung übergangen werden. |
| Menüpunkt fehlt | Benutzerrolle und Newsletter-Berechtigungen durch einen Administrator prüfen lassen. |

Bei Bedarf kann ein Administrator das Debug-Logging in den Einstellungen aktivieren und **PS-eNewsletter → Logs** prüfen. Logs können personenbezogene Daten enthalten und sollten geschützt sowie nach der Fehlersuche angemessen bereinigt werden.
