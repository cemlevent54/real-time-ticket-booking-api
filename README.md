# real-time-ticket-booking-api

## Table of Contents

- [📖 Introduction](#introduction)
- [📋 Problem Definition](#problem-definition)
  - [🔬 Problem Analysis](#problem-analysis)
  - [💡 Problem Solution Approach](#problem-solution-approach)
     -[ Layered Architecture](#layered-architecture)
     -[ Design Principles](#design-principles)
     -[ Concurrency Solution](#concurrency-solution)
     -[ Why Not Pessimistic or Optimistic Lock?](#why-not-pessimistic-or-optimistic-lock)
- [🔧 Technologies Used](#technologies-used)
- [⬇️ Installation Instructions](#installation-instructions)
  - [🗄️ Database Infrastructure](#database-infrastructure)
  - [💻 Backend](#backend)
  - [🖥️ Testing](#testing)
- [🗂️ Database Diagrams](#database-diagrams)
- [📚 API Documentation](#api-documentation)
- [🧪 Testing Documentation](#testing-documentation)
  - [✅ Unit Tests](#unit-tests)
  - [🎯 Feature Tests](#feature-tests)
- [📁 Complete Folder Structure](#complete-folder-structure)
- [💬 Questions](#questions)


### Introduction

Bu proje, bir etkinlik veya ulaşım sistemi için gerçek zamanlı bilet rezervasyonu 
yapmayı mümkün kılan bir REST API’dir. Amaç, aynı bilet için birden fazla kullanıcının 
aynı anda rezervasyon yapmaya çalıştığı durumlarda ortaya çıkan eşzamanlılık (concurrency) 
problemlerini çözmektir. Laravel framework’ü kullanılarak geliştirilmiş bu API; 
modüler, test edilebilir ve ölçeklenebilir bir yapıya sahiptir. Kullanıcılar, bilet seçimi 
ve ödeme işlemlerini sorunsuz şekilde gerçekleştirebilir, sistem ise aynı biletin 
birden fazla kişi tarafından rezerve edilmesini önler.

### Problem Definition

Geleneksel bilet rezervasyon sistemlerinde, birden fazla kullanıcı aynı anda aynı bilet için 
rezervasyon yapmaya çalıştığında sistemde tutarsızlıklar oluşabilir. Örneğin, iki kullanıcı 
aynı bilet için ödeme sürecini başlattığında, sistem aynı biletin iki defa satılmasına 
izin verebilir. Bu tür durumlar hem müşteri memnuniyetsizliğine hem de finansal 
kayıplara yol açar.


Bu proje ile çözülmek istenen temel problemler şunlardır:

1. **Çakışan rezervasyon talepleri:** Aynı bilet için eşzamanlı olarak yapılan rezervasyon 
isteklerinin güvenli bir şekilde yönetilmesi.

2. **Veri Tutarlılığı:** Bilet durumu her zaman doğru ve güncel olmalı; satılmış bir bilet 
tekrar satışa sunulmamalı.

3. **Hız ve performans:** Yüksek trafikli durumlarda bile sistem sorunsuz çalışmalı ve 
kullanıcılar bekletilmemeli.


### Problem Analysis

1. **Bilet Seçimi:** Kullanıcılar biletleri görüntüler ve bir bilet seçer. Bu aşamada sistem,
biletin mevcut olup olmadığını kontrol eder.

2. **Rezervasyon başlatma:** Kullanıcı rezervasyon talebinde bulunduğunda, eğer koltuk müsait ise 
sistem geçici bir rezervasyon oluşturur. Bu rezervasyon belirli bir süre boyunca kullanıcıya ayrılır 
ve bu süre içinde kullanıcı ödeme işlemini tamamlamalıdır.

3. **Rezervasyon onaylama:** Belirlenen süre içerisinde kullanıcı ödeme işlemini tamamlarsa, 
rezervasyon 
onaylanır ve bilet oluşturulur. Bu durumda koltuk artık satılmış olarak işaretlenir ve başka bir 
kullanıcı tarafından rezerve edilemez.

4. **Eşzamanlı istekler:** Birden fazla kullanıcı aynı anda aynı bilet için rezervasyon talebinde 
bulunabilir. Bu durumda sistem, sadece bir kullanıcının rezervasyonunu kabul etmeli ve diğer 
istekleri reddetmelidir. Aksi takdirde aynı bilet birden fazla kişiye satılabilir.

5. **Süresi dolan rezervasyonlar:** Eğer kullanıcı belirlenen süre içerisinde ödeme işlemini 
tamamlamazsa, geçici rezervasyon iptal edilir ve koltuk tekrar müsait hale gelir. Bu işlem otomatik 
olarak sistem tarafından gerçekleştirilir.


### Problem Solution Approach

Bu proje, gerçek zamanlı bilet rezervasyonunda eşzamanlılık problemlerini çözmek için 
tasarlanmıştır. Kullanıcılar aynı anda aynı koltuğu rezerve etmeye çalıştığında veri 
tutarlılığını korumak kritik bir noktadır. Projede bunun çözümü, mimari yapı, iş mantığı ve 
veritabanı tasarımı üzerinden bir arada sağlanmıştır.

1. **Katmanlı Mimari (Layered Architecture)**
Proje, katmanlı mimari yaklaşımını benimsemiştir. Bu, kodun okunabilirliğini ve 
test edilebilirliğini artırır. Her katmanın sorumlulukları net olarak ayrılmıştır:
   - **Controller Katmanı:** HTTP isteklerini alır ve doğrulama yapar. İş mantığını direkt olarak burada yazmak yerine, Service katmanına yönlendirir. 
   Böylece Controller sadece API uç noktası işlevi görür.
   - **Service Katmanı:** İş mantığının merkezi burasıdır. Rezervasyon oluşturma, satın alma, 
   iptal ve expired rezervasyon temizleme gibi tüm işlemler burada yönetilir. Bu katman, 
   işlemleri transaction içine alarak atomic (bölünmez) hale getirir ve veri tutarlılığını 
   garanti eder.
   - **Repository Katmanı:** Veritabanı ile ilgili tüm işlemler bu katmanda yapılır. 
   Repository'ler interface tabanlı tasarlanmıştır, bu sayede farklı veri kaynaklarına veya test 
   ortamına geçiş kolaydır. Ayrıca veritabanı sorgularını soyutlayarak Service katmanının 
   temiz kalmasını sağlar. 
   - **Model Katmanı:** Veritabanı tablolarını temsil eden Eloquent modeller bulunur. 
   ORM sayesinde veritabanı işlemleri basit metodlarla yönetilir.

2. **Tasarım Prensipleri**
   - **SOLID Prensipleri:** Kod, Single Responsibility Principle (SRP) ve Dependency Inversion Principle (DIP) gibi prensiplere göre yazılmıştır. Her sınıf tek bir sorumluluğa sahiptir ve bağımlılıklar interface üzerinden yönetilir. Bu, sistemi hem genişletilebilir hem de test edilebilir yapar.
   - **Dependency Injection:** Tüm servisler ve repository bağımlılıkları constructor ile enjekte edilir. Böylece testlerde mock objeler kullanılabilir ve servisler daha esnek olur.
   - **Interface-Based Design:** Repository'ler interface üzerinden tanımlandığı için farklı veritabanı veya storage çözümleri kolayca entegre edilebilir.
   
3. **Eşzamanlılık (Concurrency) Çözümü**
Projenin en kritik noktası eşzamanlı rezervasyon durumudur:
    1. **Unique Constraint Kullanımı**
       - Her koltuk için veritabanında unique constraint tanımlıdır (event_id + seat_id).
       - Aynı anda birden fazla kullanıcı aynı koltuğu rezerve etmeye çalıştığında, veritabanı bir duplicate entry hatası döndürür.
       - Bu sayede pessimistic veya optimistic locking kullanmadan, veritabanı seviyesinde atomic ve güvenli bir kontrol sağlanır.
    2. **Transaction Kullanımı**
       - Rezervasyon ve satın alma işlemleri transaction içine alınır.
       - Eğer işlem sırasında bir hata oluşursa, tüm değişiklikler rollback olur ve veri tutarlılığı korunur.
    3. **Kritik Adımların Yönetimi**
       - Koltuk müsait mi kontrolü
       - Expired rezervasyonların temizlenmesi
       - Rezervasyon oluşturma
       - Koltuk durumunu güncelleme
    Bu adımlar transaction içinde yapılır, böylece aynı anda iki işlem çakışsa bile DB constraint devreye girer ve sadece bir işlem başarılı olur.
    4. **Logging ve Transaction Log**
       - Her işlem için detaylı log tutulur (reservation_request, reservation_created, reservation_failed, purchase_success vb.).
       - Bu sayede hem hata ayıklama kolaylaşır hem de sistem davranışları izlenebilir.

4. **Neden Pessimistic veya Optimistic Lock Kullanılmadı?**

- Unique constraint zaten çoğu eşzamanlılık senaryosunda yeterli güvenliği sağlar.
- Pessimistic lock performansı düşürür ve deadlock riskini artırır.
- Optimistic lock, version kontrolü ve ekstra kod karmaşıklığı gerektirir.
- Bu sistem için koltuk çakışmaları nadiren olur, bu yüzden DB constraint + transaction kombinasyonu en basit ve etkili çözümdür.


### Technologies Used

- Laravel 12.38.1
- PHP 8.4.11
- SQLite
- Composer
- PHPUnit
- Eloquent ORM

