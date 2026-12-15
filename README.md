## boerbert-2026

# instructies db

1. ga naar http://localhost/phpmyadmin

2. klik op de knop databases bovenin

 ![screenshot phpmyadmin](image.png)

3. maak een database aan met de naam boer_bert. let op dat in de dropdown utfmb4_general_ci staat, in principe zou dit de default moeten zijn.

4. ga naar de pagina van de boer_bert database, bovenin zie je een knop waar sql opstaat, klik daar op

5. copy de volledige inhoud van schema.sql in het inputveld. druk daarna op starten. als het goed is zie je dan een scherm met alleen groene bevestigingen. als dit niet zo is, maak een screenshot van de error en zet die in de groepschat. als je nu terug gaat naar de database pagina (structuur), dan zou je 12 tabellen moeten zien. als dit niet zo is, laat het weten.

6. terug naar je code-editor. maak een bestandje aan met de naam "db_config.php". deze staat in de .gitignore en kan dus veilig door iedereen naar hun situatie aangepast worden.

7. kopieer de inhoud van db-config-example.php in db_config.php.

8. run in de terminal "php seed.php"

9. check de website voor errors.