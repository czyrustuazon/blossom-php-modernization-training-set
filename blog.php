<?PHP
/*
	What this page does:
		- Used to view a user's blog (public)
		- Pagination has been implemented here
		
	Features:
		~ Anti-spam timer - prevents a user from making sussive posts minutes apart from each other
*/
require_once("includes/text_filter.php"); 
require_once("includes/global_functions.php"); 
require_once("includes/db_commands.php"); 
require_once("includes/constants.php"); 

session_start();
session_regenerate_id(true);
db_connect('user');

if (!empty($_GET['user'])) // This page will appear as blank if a person username is not entered
{
	$get_this_user = numbers_and_letters_only($_GET['user']); // username is used to find their ID
	$execute = db_query("Select id FROM member_person WHERE user_name = '{$get_this_user}'");
	$results = mysql_fetch_assoc ($execute);
	$_SESSION['desired_user_id'] = $results['id'];  // then it's stored here. Needed to do this to make pagination work
}
if (empty($_SESSION['desired_user_id']))
{
	redirect_to (DEFAULT_REDIRECT);
}

db_connect('blog');
html_head(SITE_TITLE); 

navigation_bar(@$_SESSION['desired_user_id']); // change this soon to default usr's id

if (!empty($_GET['data'])) // This is what happens when the person clicks on a picture
{
	// Find the post related to the get varaible of DATA
	$article_id = max_length($_GET['data'], ID_LENGTH);
	$execute = db_query("SELECT user_id from blog_post where id = '{$article_id}' and visible='1'");
	$exists = mysql_num_rows($execute);
	$execute = db_query("SELECT user_id from blog_post where id = '{$article_id}' and visible='1'");	
	
	// get the user id so we can get their post without any conflict
	$get_user_id = mysql_fetch_assoc($execute);
	$user_id = $get_user_id['user_id'];


	submit_comment($article_id);
	
	// If an entry was found, then a cache was already created
	if ($exists != 0) 
	{
		$execute = db_query("
		
		SELECT 
		blog_post.id,				
		blog_post.post_title,
		blog_post.post_content,
		blog_post.date_created,
		blog_post.date_edited,
		blog_post.category_id,
		blog_post.comments_enabled,
		member_person.user_name
		
		FROM blog_post, member_person
		
		WHERE blog_post.user_id = member_person.id 
		AND blog_post.id = '{$article_id}' 
		AND member_person.id = '{$user_id}'
		
		AND visible='1'");
		
		
		// Output the votes and tags associated with the image
		
		$_SESSION['post_id'] = $article_id;
		$_SESSION['post_content'] = output_posts($execute);;
		
		output_comments($article_id);
	}
	else // Image cache has yet to exist. Create it first before before displaying credits
	{	
		echo 'Article not found. Please try again.';
	}
	db_close();	
}
else if(!empty($_GET['com']))
{
// Session['image'] note: I feel like altering the page links in output_image_comments, I decided to use Sessions to store the image's name. Probably could use dynamic_numbered_pages function to do the trick by storing the id name in a $_GET

	// First display the picture
	echo $_SESSION['post_content'];
	output_comments($_SESSION['post_id']);
		
}
else if (!empty($_GET['sort_by']))
{
	$search = max_length($_GET['sort_by'], MAX_LENGTH_CATEGORY);
	
	$execute = db_query("SELECT user_id from blog_category where id ='{$search}'");
	$results = mysql_fetch_assoc($execute);
	$user_id_of_blogger = $results['user_id'];
	
	$current_page = !empty($_GET['page']) ? numbers_only(($_GET['page'])) : 1;
	$these_tables = 'blog_post, member_person';
	$these_columns = 'blog_post.id,				
		blog_post.post_title,
		blog_post.post_content,
		blog_post.date_created,
		blog_post.category_id,
		blog_post.date_edited,
		blog_post.comments_enabled,
		member_person.user_name ';
	$where =  "WHERE blog_post.user_id =member_person.id
	AND category_id = '{$search}'
	AND member_person.id = '{$user_id_of_blogger}'
	ORDER BY blog_post.date_created DESC";
	
	$value = pagination_script (COMMENTS_PER_ROW, $current_page, $these_columns, $these_tables, $where);
	
	output_posts($value['execution']);
	
	echo '<div align="center">';
	dynamic_numbered_pages($value['total_pages'], $value['current_page'], $search);
	echo '</div>';
}
else // display all of the user's blog postings
{
	$current_page = !empty($_GET['page']) ? numbers_only(($_GET['page'])) : 1;
	$these_tables = 'blog_post, member_person';
	$these_columns = 'blog_post.id,				
		blog_post.post_title,
		blog_post.post_content,
		blog_post.date_created,
		blog_post.date_edited,
		blog_post.comments_enabled,
		blog_post.category_id,
		member_person.user_name ';
	$where =  "WHERE blog_post.user_id = member_person.id
	AND member_person.id = '".@$_SESSION['desired_user_id']."'
	ORDER BY blog_post.date_created DESC";
	
	$value = pagination_script (COMMENTS_PER_ROW, $current_page, $these_columns, $these_tables, $where);
	
	output_posts($value['execution']);

	numbered_pages ($value['total_pages'], $value['current_page'], 'page');
}


function output_comments($article_id)
{
	$member_status = !empty($_SESSION['status']) ? $_SESSION['status'] : 'Guest_Only';
	
	$current_page = numbers_only(@$_GET['com']);
	$table_columns = 'blog_comment.comment_content, 
	blog_comment.date_created, 
	blog_comment.id,
	member_person.user_name, 
	blog_comment.date_edited';
	
	$tables = 'blog_comment, 
	member_person';
	
	$where_condition = "WHERE blog_comment.post_id_origin='".$_SESSION['post_id'] ."'
	AND blog_comment.commenter_user_id = member_person.id ORDER BY blog_comment.date_created DESC";
	
	// Determine how many pages there are, at the same time print out the comments relating to the image
	// tables being used: comment, user and comment_votes
	$value = pagination_script (COMMENTS_PER_ROW, $current_page, $table_columns, $tables, $where_condition);
				
	echo "<div>";
	$i = 0;
	while ($results = mysql_fetch_assoc($value['execution']))
	{
		$i++;
		echo "<A name='{$i}'><br/>Comment: ", db_output($results['comment_content'])."<br/></A>";
		echo "Date: ", db_output($results['date_created'])."<br/>";
		echo "User Name: ", db_output($results['user_name'])."<br/>";
		echo !empty($results['date_edited']) ? "Edited: ".db_output($results['date_edited'])."<br/>" : '';
							
	}
	// If the user isn't logged in, then they not allow to SEE the form for making comments
	if(validate_user(@$_SESSION['user_id'], $member_status))
	{
		echo "<form id='form1' name='form1' method='post' action='?data={$article_id}'>";
		echo '<textarea name="comment" id="textarea" cols="45" rows="5"></textarea>';
		echo '<input type="submit" name="new_comment" id="button" value="Submit" />';
		echo '</form>';
	}
	else
	{
		echo 'Please sign-in if you wish to leave a comment.';
	}		
	echo "</div>";

	// Use the data obtained by pagination_script to print out pages for the comment produced
	numbered_pages ($value['total_pages'], $value['current_page'], 'com');
}
function submit_comment($object_id)
{
	$user_id = !empty($_SESSION['user_id']) ? $_SESSION['user_id'] : 'Guest_Only';
	$ip_address = max_length($_SERVER['REMOTE_ADDR'], MAX_LENGTH_IP);
	$member_status = !empty($_SESSION['status']) ? $_SESSION['status'] : 'Guest_Only';

	if(!empty($_POST['new_comment']) && validate_user(@$_SESSION['user_id'], $member_status) && (anti_spam_timer ($user_id, $member_status, $ip_address)))
	{	
		// spam filter makes current database set to user, must change back to
		db_connect('blog');
		
	 	$execute = db_query("SELECT * from blog_post where id = '{$object_id}' and visible='1' and comments_enabled='1'");
		$exists = mysql_num_rows($execute);
	
		if ($exists != 0) 
		{		
			$results			= mysql_fetch_assoc($execute);
			
			$generated_id 		= random_char_generator(ID_LENGTH);
			$generated_id 		= chk_rand_duplicate ($generated_id, "SELECT id FROM blog_comment WHERE id='{$generated_id}'");
	
			$comment_text		= max_length ($_POST['comment'], MAX_LENGTH_COMMENT);
		
			date_default_timezone_set  (DEFAULT_TIME_ZONE);
			$date_created		= max_length(DEFAULT_TIME. TIME_ZONE_PREFIX, MAX_LENGTH_DATE);
			$ip_address			= max_length($_SERVER['REMOTE_ADDR'], MAX_LENGTH_IP);
			
			$owner_user_id		= $results['user_id'];	// NO NEED TO SANITIZE
			$commenter_user_id	= !empty($_SESSION['user_id']) ? $_SESSION['user_id'] : 'Guest_Only'; // NO NEED TO SANITIZE
			$is_mother			= 9; // 9 = NOT APPLICABLE
			$comment_root_mother= $generated_id; // NO (NOT THE FIRST COMMENT TO REPLY TO ANOTHER EXISTING COMMENT)
			$replying_to_comment= 0; // NO (NOT REPLYING TO ANY COMMENTS)
			$post_id_origin		= $object_id;
			
			$execute = db_query("SELECT category_id FROM blog_post where id = '{$object_id}'");
			$results = mysql_fetch_assoc($execute);
			$category_id = $results['category_id'];
			
			db_query("Insert into blog_comment
			(id,
			category_id,
			comment_content,
			date_created,
			date_edited,			
			user_id,
			commenter_user_id,
			is_mother,
			comment_root_mother,
			replying_to_comment,
			post_id_origin,
			ip_address)
			
			Values (
			'{$generated_id}',
			'{$category_id}',
			'{$comment_text}', 
			'{$date_created}', 
			'{$date_created}', 			
			'{$owner_user_id}',
			'{$commenter_user_id}',									 
			'{$is_mother}',
			'{$comment_root_mother}',
			'{$replying_to_comment}',
			'{$post_id_origin}',
			'{$ip_address}')
			");
			
			echo "Post is a success";
		}
		else
		{
			echo 'An error has occured';
		}
		
	}
	// spam filter makes current database set to user, must change back to media
	db_connect('blog'); 

}
function navigation_bar($user_id) // Generates a lists of categories from the user's blog
{
//	<a href="index.php?gallery=true">Photo Gallery</a></div>
?>
	<div class="navigation">		
	<?PHP
	$category_execution = db_query("SELECT * 
	FROM blog_category 
	WHERE user_id = '{$user_id}' 
	ORDER BY display_order DESC");
				
	while ($category_results = mysql_fetch_assoc($category_execution))
	{	
		$cat_id = $category_results['id'];
		echo "<div class='category'>{$category_results['category_name']}</div>";
				
		$content_execution = db_query("SELECT *
		FROM blog_post 
		WHERE category_id = '{$cat_id}' 
		ORDER BY date_created DESC");
		
		echo "<div class='sub-category'>";
		while ($content_results = mysql_fetch_assoc($content_execution))
		{
			echo "<a href='?data=".$content_results['id']."'>". $content_results['post_title'] .'</a><br />';
		}
		echo "</div> <br/><br/>";
	
	}
	?>
	
	</div>
    <?PHP
}
function output_posts($execute)
{
	$post_article = '';
	while($results = mysql_fetch_assoc($execute))
	{
		$post_id_origin = $results['id'];
		$find_num_comments = db_query("SELECT Count(*)
		FROM blog_comment 
		WHERE post_id_origin = '".$post_id_origin ."'");
		
		$num_comments = mysql_fetch_array($find_num_comments);
			
		$post_article .= 'Post Title:'.db_output($results['post_title']). '<br/>';
		$post_article .= 'Post Content:'.db_output($results['post_content']). '<br/>';
		$post_article .= 'Date Created:'.db_output($results['date_created']). '<br/>';
		$post_article .= 'Date Edited:'.db_output($results['date_edited']). '<br/>';
		$post_article .= 'Comments Enabled:'.db_output($results['comments_enabled']). '<br/>';
		$post_article .= 'User name:'.db_output($results['user_name']). '<br/>';
			
		$run = db_query("SELECT * FROM blog_category where id ='{$results['category_id']}'");
		$label = mysql_fetch_assoc($run);
				
		$post_article .= db_output($results['date_edited']). "| Label: <a href='?sort_by={$label['id']}'>{$label['category_name']}</a> | ". "<a href='?data=".numbers_and_letters_only($post_id_origin)."'>". "Comments({$num_comments[0]})" .'</a><br/><br/>';
		
	}
	echo $post_article;
}

html_foot();
?>