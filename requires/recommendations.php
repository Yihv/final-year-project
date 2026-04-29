```php
<?php
 
class RecommendationHelper

{

    private $mysqli;
 
    public function __construct($mysqli)

    {

        $this->mysqli = $mysqli;

    }
 
    public function getRecommendedShopsForUser($userId, $limit = 6, $cityId = null)

    {

        $query = "

            SELECT 

                s.id,

                s.name,

                s.logo,

                s.banner,

                s.address,

                s.phone,

                s.description,

                s.view_count,

                c.name as category_name,

                ct.name as city_name,

                t.name as township_name,

                COALESCE(SUM(usv.visit_count), 0) as visit_count,

                AVG(r.rating) as avg_rating,

                COUNT(DISTINCT r.id) as review_count

            FROM shops s

            LEFT JOIN categories c ON s.category_id = c.id

            LEFT JOIN cities ct ON s.city_id = ct.id

            LEFT JOIN townships t ON s.township_id = t.id

            LEFT JOIN user_shop_visits usv 

                ON s.id = usv.shop_id AND usv.user_id = ?

            LEFT JOIN reviews r ON s.id = r.shop_id

            WHERE s.is_active = 1

        ";
 
        if ($cityId) {

            $query .= " AND s.city_id = ?";

        }
 
        $query .= "

            GROUP BY s.id

            ORDER BY visit_count DESC, avg_rating DESC, s.view_count DESC

            LIMIT ?

        ";
 
        $stmt = $this->mysqli->prepare($query);

        if (!$stmt) {

            return [];

        }
 
        if ($cityId) {

            $stmt->bind_param("iii", $userId, $cityId, $limit);

        } else {

            $stmt->bind_param("ii", $userId, $limit);

        }
 
        $stmt->execute();

        $result = $stmt->get_result();

        $shops = $result->fetch_all(MYSQLI_ASSOC);

        $stmt->close();
 
        return $shops;

    }
 
    public function getTopRatedShopsByCategory($categoryId, $limit = 6, $cityId = null)

    {

        $query = "

            SELECT

                s.id,

                s.name,

                s.logo,

                s.banner,

                s.address,

                s.phone,

                s.description,

                s.view_count,

                c.name as category_name,

                ct.name as city_name,

                t.name as township_name,

                AVG(r.rating) as avg_rating,

                COUNT(DISTINCT r.id) as review_count

            FROM shops s

            LEFT JOIN categories c ON s.category_id = c.id

            LEFT JOIN cities ct ON s.city_id = ct.id

            LEFT JOIN townships t ON s.township_id = t.id

            LEFT JOIN reviews r ON s.id = r.shop_id

            WHERE s.category_id = ? AND s.is_active = 1

        ";
 
        if ($cityId) {

            $query .= " AND s.city_id = ?";

        }
 
        $query .= "

            GROUP BY s.id

            HAVING COUNT(DISTINCT r.id) > 0

            ORDER BY avg_rating DESC, review_count DESC

            LIMIT ?

        ";
 
        $stmt = $this->mysqli->prepare($query);

        if (!$stmt) {

            return [];

        }
 
        if ($cityId) {

            $stmt->bind_param("iii", $categoryId, $cityId, $limit);

        } else {

            $stmt->bind_param("ii", $categoryId, $limit);

        }
 
        $stmt->execute();

        $result = $stmt->get_result();

        $shops = $result->fetch_all(MYSQLI_ASSOC);

        $stmt->close();
 
        return $shops;

    }
 
    public function getTopSellingProducts($limit = 10, $cityId = null)

    {

        $query = "

            SELECT

                p.id,

                p.name,

                p.description,

                p.price,

                p.image,

                p.view_count,

                p.is_top_sell,

                s.id as shop_id,

                s.name as shop_name,

                s.address as shop_address,

                c.name as category_name,

                ct.name as city_name,

                t.name as township_name

            FROM products p

            JOIN shops s ON p.shop_id = s.id

            JOIN categories c ON s.category_id = c.id

            JOIN cities ct ON s.city_id = ct.id

            JOIN townships t ON s.township_id = t.id

            WHERE p.is_active = 1 AND p.is_top_sell = 1

        ";
 
        if ($cityId) {

            $query .= " AND s.city_id = ?";

        }
 
        $query .= "

            ORDER BY p.view_count DESC

            LIMIT ?

        ";
 
        $stmt = $this->mysqli->prepare($query);

        if (!$stmt) {

            return [];

        }
 
        if ($cityId) {

            $stmt->bind_param("ii", $cityId, $limit);

        } else {

            $stmt->bind_param("i", $limit);

        }
 
        $stmt->execute();

        $result = $stmt->get_result();

        $products = $result->fetch_all(MYSQLI_ASSOC);

        $stmt->close();
 
        return $products;

    }
 
    public function getUserFrequentCategories($userId, $limit = 5)

    {

        $query = "

            SELECT

                c.id,

                c.name,

                c.description,

                COUNT(usv.id) as total_visits,

                COUNT(DISTINCT s.id) as shop_count

            FROM categories c

            JOIN shops s ON c.id = s.category_id

            JOIN user_shop_visits usv ON s.id = usv.shop_id

            WHERE usv.user_id = ?

            GROUP BY c.id

            ORDER BY total_visits DESC

            LIMIT ?

        ";
 
        $stmt = $this->mysqli->prepare($query);

        if (!$stmt) {

            return [];

        }
 
        $stmt->bind_param("ii", $userId, $limit);

        $stmt->execute();

        $result = $stmt->get_result();

        $categories = $result->fetch_all(MYSQLI_ASSOC);

        $stmt->close();
 
        return $categories;

    }

}



 